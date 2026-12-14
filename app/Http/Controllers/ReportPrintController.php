<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentReport;
use Barryvdh\DomPDF\Facade\Pdf;
use DOMElement;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ReportPrintController extends Controller
{
    public function printSingle(Classroom $classroom, ReportPeriod $period, Student $student, string $type): Response
    {
        $this->authorizeHomeroom($classroom);
        abort_unless($classroom->students()->whereKey($student->id)->exists(), 404);

        return $this->renderDocument($classroom, $period, collect([$student]), $type, Str::slug($student->nis.'-'.$student->name));
    }

    public function printBatch(Classroom $classroom, ReportPeriod $period, string $type): Response
    {
        $this->authorizeHomeroom($classroom);
        $students = $classroom->studentsForPeriod($period);

        return $this->renderDocument($classroom, $period, $students, $type, Str::slug($classroom->name));
    }

    private function authorizeHomeroom(Classroom $classroom): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && (int) $classroom->homeroom_teacher_id !== (int) $user->id)) {
            abort(403, 'Anda tidak memiliki akses cetak untuk kelas ini.');
        }
    }

    private function renderDocument(
        Classroom $classroom,
        ReportPeriod $period,
        Collection $students,
        string $type,
        string $nameSlug,
    ): Response {
        abort_unless(in_array($type, ['cover', 'biodata', 'rapor'], true), 404);

        $classroom->load('homeroomTeacher');
        $period->load('academicYear');

        $school = SchoolProfile::first() ?? new SchoolProfile(['name' => 'SMK CONTOH']);
        $printPlace = $period->report_place ?: ($school->city ?: 'Kota Contoh');
        $printDate = $period->report_date
            ? $period->report_date->translatedFormat('d F Y')
            : now()->translatedFormat('d F Y');

        if ($type === 'cover') {
            $pdf = Pdf::loadView('pdf.cover', [
                'students' => $students,
                'school' => $school,
            ])->setPaper('a4', 'portrait');

            return $pdf->stream("cover-{$nameSlug}.pdf");
        }

        if ($type === 'biodata') {
            $biodataDate = $period->biodataDateForGradeLevel($classroom->grade_level);
            $biodataPrintDate = $biodataDate
                ? $biodataDate->translatedFormat('d F Y')
                : now()->translatedFormat('d F Y');

            $pdf = Pdf::loadView('pdf.biodata', [
                'students' => $students,
                'school' => $school,
                'printPlace' => $printPlace,
                'printDate' => $biodataPrintDate,
            ])->setPaper('a4', 'portrait');

            return $pdf->stream("biodata-{$nameSlug}.pdf");
        }

        $layout = $period->layoutConfig();
        $groupOrder = $layout['group_order'] ?? [];

        $curriculumItems = $classroom->curriculumSubjects();
        $groupedSubjects = $curriculumItems
            ->groupBy(fn ($gls) => $gls->displayGroupName())
            ->sortBy(function ($items, string $groupName) use ($groupOrder): int {
                $pos = array_search($groupName, $groupOrder, true);

                return $pos === false ? 9999 : $pos;
            });

        $gradesByStudent = Grade::where('report_period_id', $period->id)
            ->where('classroom_id', $classroom->id)
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $rows) => $rows->keyBy('subject_id'));

        $reportsByStudent = StudentReport::with('extracurriculars')
            ->where('report_period_id', $period->id)
            ->where('classroom_id', $classroom->id)
            ->get()
            ->keyBy('student_id');

        $items = $students->map(fn (Student $student) => [
            'student' => $student,
            'groupedSubjects' => $groupedSubjects,
            'grades' => $gradesByStudent->get($student->id, collect()),
            'report' => $reportsByStudent->get($student->id),
        ]);

        $pdf = Pdf::loadView('pdf.rapor', [
            'items' => $items,
            'classroom' => $classroom,
            'period' => $period,
            'school' => $school,
            'printPlace' => $printPlace,
            'printDate' => $printDate,
            'layout' => $layout,
        ])->setPaper('a4', 'portrait');

        $this->configureRaporPaginationCallbacks($pdf->getDomPDF(), $items->count() > 1);

        return $pdf->stream("rapor-{$nameSlug}-".Str::slug($period->label()).'.pdf');
    }

    /**
     * Atur ulang nomor halaman per murid dan tampilkan identitas murid di footer saat cetak massal.
     */
    private function configureRaporPaginationCallbacks(Dompdf $dompdf, bool $drawStudentLabel): void
    {
        $currentStudentId = null;
        $studentLabel = '';
        $studentPage = 0;
        $lastPageNumber = 0;
        $pageSlot = null;
        $studentSlot = null;

        $dompdf->setCallbacks([
            [
                'event' => 'begin_frame',
                'f' => function ($frame, $canvas) use (
                    &$currentStudentId,
                    &$studentLabel,
                    &$studentPage,
                    &$lastPageNumber,
                    &$pageSlot,
                    &$studentSlot,
                ): void {
                    $node = $frame->get_node();
                    if (! ($node instanceof DOMElement)) {
                        return;
                    }

                    if ($node->hasAttribute('data-footer-page')) {
                        $pos = $frame->get_position();
                        $cb = $frame->get_containing_block();
                        $pageSlot = ['x' => (float) $pos['x'], 'y' => (float) $pos['y'], 'w' => (float) $cb['w']];
                    }

                    if ($node->hasAttribute('data-footer-student')) {
                        $pos = $frame->get_position();
                        $studentSlot = ['x' => (float) $pos['x'], 'y' => (float) $pos['y']];
                    }

                    if ($node->hasAttribute('data-student-id')) {
                        $studentId = $node->getAttribute('data-student-id');
                        $pageNumber = $canvas->get_page_number();

                        if ($studentId !== $currentStudentId) {
                            $currentStudentId = $studentId;
                            $studentLabel = $node->getAttribute('data-student-label');
                            $studentPage = 1;
                            $lastPageNumber = $pageNumber;
                        } elseif ($pageNumber > $lastPageNumber) {
                            $studentPage++;
                            $lastPageNumber = $pageNumber;
                        }
                    }
                },
            ],
            [
                'event' => 'end_page_render',
                'f' => function ($frame, $canvas, $fontMetrics) use (
                    &$studentLabel,
                    &$studentPage,
                    &$lastPageNumber,
                    &$pageSlot,
                    &$studentSlot,
                    $drawStudentLabel,
                ): void {
                    $pageNumber = $canvas->get_page_number();
                    if ($pageNumber > $lastPageNumber) {
                        $studentPage++;
                        $lastPageNumber = $pageNumber;
                    }

                    $font = $fontMetrics->getFont('DejaVu Sans', 'italic');
                    $fontSize = 7.8;
                    $color = [55 / 255, 65 / 255, 81 / 255];

                    if ($pageSlot !== null) {
                        $pageText = 'Halaman '.$studentPage;
                        $textWidth = $fontMetrics->getTextWidth($pageText, $font, $fontSize);
                        $x = $pageSlot['x'] + $pageSlot['w'] - $textWidth;
                        $canvas->text($x, $pageSlot['y'], $pageText, $font, $fontSize, $color);
                    }

                    if ($drawStudentLabel && $studentSlot !== null && $studentLabel !== '') {
                        $canvas->text($studentSlot['x'], $studentSlot['y'], $studentLabel, $font, $fontSize, $color);
                    }
                },
            ],
        ]);
    }
}
