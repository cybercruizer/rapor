<?php

namespace App\Livewire\Teacher;

use App\Exports\GradeTemplateExport;
use App\Imports\GradesImport;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Upload Nilai Excel - Guru Mapel')]
class GradeUploadManager extends Component
{
    use WithFileUploads;

    public ?int $selectedAssignmentId = null;

    public ?int $selectedPeriodId = null;

    public $excelFile = null;

    public bool $showConfirmImportModal = false;

    public string $confirmFileName = '';

    public ?int $importedCount = null;

    public ?int $skippedCount = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public function mount(): void
    {
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();

        $this->selectedPeriodId = $activePeriod?->id;

        if ($activeYear) {
            $firstAssignment = TeachingAssignment::where('academic_year_id', $activeYear->id)
                ->where('teacher_id', Auth::id())
                ->first();
            $this->selectedAssignmentId = $firstAssignment?->id;
        }
    }

    public function downloadTemplate()
    {
        $assignment = $this->resolveSelectedAssignment();
        $period = $this->resolveSelectedPeriod();

        if (! $assignment || ! $period) {
            session()->flash('error', 'Pilih penugasan kelas/mapel dan periode rapor terlebih dahulu.');

            return null;
        }

        $filename = sprintf(
            'template-nilai-%s-%s-%s.xlsx',
            Str::slug($assignment->classroom->name),
            Str::slug($assignment->subject->code),
            Str::slug($period->label())
        );

        return Excel::download(
            new GradeTemplateExport($assignment->classroom, $assignment->subject, $period),
            $filename
        );
    }

    public function confirmImport(): void
    {
        $this->validate([
            'selectedAssignmentId' => ['required', 'integer'],
            'selectedPeriodId' => ['required', 'integer'],
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        if (! $this->resolveSelectedAssignment() || ! $this->resolveSelectedPeriod()) {
            session()->flash('error', 'Penugasan atau periode rapor tidak valid.');

            return;
        }

        $this->confirmFileName = $this->excelFile->getClientOriginalName();
        $this->showConfirmImportModal = true;
    }

    public function cancelImport(): void
    {
        $this->showConfirmImportModal = false;
        $this->confirmFileName = '';
    }

    public function importGrades(): void
    {
        $this->validate([
            'selectedAssignmentId' => ['required', 'integer'],
            'selectedPeriodId' => ['required', 'integer'],
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $assignment = $this->resolveSelectedAssignment();
        $period = $this->resolveSelectedPeriod();

        if (! $assignment || ! $period) {
            $this->showConfirmImportModal = false;
            session()->flash('error', 'Penugasan atau periode rapor tidak valid.');

            return;
        }

        $import = new GradesImport(
            $period,
            $assignment->classroom,
            $assignment->subject,
            (int) Auth::id()
        );

        Excel::import($import, $this->excelFile->getRealPath());

        $this->importedCount = $import->importedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->showConfirmImportModal = false;
        $this->confirmFileName = '';
        $this->reset('excelFile');

        session()->flash('status', "Proses import selesai: {$import->importedCount} nilai disimpan.");
    }

    private function resolveSelectedAssignment(): ?TeachingAssignment
    {
        if (! $this->selectedAssignmentId) {
            return null;
        }

        return TeachingAssignment::with(['classroom.students', 'subject'])
            ->where('id', $this->selectedAssignmentId)
            ->where('teacher_id', Auth::id())
            ->first();
    }

    private function resolveSelectedPeriod(): ?ReportPeriod
    {
        if (! $this->selectedPeriodId) {
            return null;
        }

        return ReportPeriod::find($this->selectedPeriodId);
    }

    public function render()
    {
        $activeYear = AcademicYear::active();

        $assignments = $activeYear
            ? TeachingAssignment::with(['classroom', 'subject'])
                ->where('academic_year_id', $activeYear->id)
                ->where('teacher_id', Auth::id())
                ->get()
            : collect();

        $periods = $activeYear
            ? ReportPeriod::where('academic_year_id', $activeYear->id)->get()
            : collect();

        $selectedAssignment = $this->resolveSelectedAssignment();
        $selectedPeriod = $this->resolveSelectedPeriod();

        $students = $selectedAssignment
            ? $selectedAssignment->classroom->studentsForPeriod($selectedPeriod)
            : collect();

        $gradesByStudent = ($selectedAssignment && $selectedPeriod)
            ? Grade::where('report_period_id', $selectedPeriod->id)
                ->where('classroom_id', $selectedAssignment->classroom_id)
                ->where('subject_id', $selectedAssignment->subject_id)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('livewire.teacher.grade-upload-manager', [
            'activeYear' => $activeYear,
            'assignments' => $assignments,
            'periods' => $periods,
            'selectedAssignment' => $selectedAssignment,
            'selectedPeriod' => $selectedPeriod,
            'students' => $students,
            'gradesByStudent' => $gradesByStudent,
        ]);
    }
}
