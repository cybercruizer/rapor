<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentReport;
use Barryvdh\DomPDF\Facade\Pdf;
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
            $pdf = Pdf::loadView('pdf.biodata', [
                'students' => $students,
                'school' => $school,
                'printPlace' => $printPlace,
                'printDate' => $printDate,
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

        return $pdf->stream("rapor-{$nameSlug}-".Str::slug($period->label()).'.pdf');
    }
}
