<?php

namespace App\Livewire\Homeroom;

use App\Exports\GradeTemplateExport;
use App\Imports\GradesImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Upload Nilai per Mapel - Wali Kelas')]
class HomeroomGradeUpload extends Component
{
    use WithFileUploads;

    public ?int $selectedClassroomId = null;

    public ?int $selectedSubjectId = null;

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
            $firstClassroom = Classroom::where('academic_year_id', $activeYear->id)
                ->where('homeroom_teacher_id', Auth::id())
                ->orderBy('grade_level')
                ->orderBy('name')
                ->first();

            $this->selectedClassroomId = $firstClassroom?->id;
            $this->selectDefaultSubject($firstClassroom);
        }
    }

    public function updatedSelectedClassroomId(): void
    {
        $classroom = $this->resolveSelectedClassroom();
        $this->selectDefaultSubject($classroom);
        $this->resetImportFeedback();
    }

    public function updatedSelectedSubjectId(): void
    {
        $this->resetImportFeedback();
    }

    public function updatedSelectedPeriodId(): void
    {
        $this->resetImportFeedback();
    }

    public function downloadTemplate()
    {
        $classroom = $this->resolveSelectedClassroom();
        $subject = $this->resolveSelectedSubject($classroom);
        $period = $this->resolveSelectedPeriod();

        if (! $classroom || ! $subject || ! $period) {
            session()->flash('error', 'Pilih kelas perwalian, mata pelajaran, dan periode rapor terlebih dahulu.');

            return null;
        }

        $filename = sprintf(
            'template-nilai-%s-%s-%s.xlsx',
            Str::slug($classroom->name),
            Str::slug($subject->code),
            Str::slug($period->label())
        );

        return Excel::download(
            new GradeTemplateExport($classroom, $subject, $period),
            $filename
        );
    }

    public function confirmImport(): void
    {
        $this->validate([
            'selectedClassroomId' => ['required', 'integer'],
            'selectedSubjectId' => ['required', 'integer'],
            'selectedPeriodId' => ['required', 'integer'],
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $classroom = $this->resolveSelectedClassroom();
        $subject = $this->resolveSelectedSubject($classroom);
        $period = $this->resolveSelectedPeriod();

        if (! $classroom || ! $subject || ! $period) {
            session()->flash('error', 'Kelas, mata pelajaran, atau periode rapor tidak valid.');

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
            'selectedClassroomId' => ['required', 'integer'],
            'selectedSubjectId' => ['required', 'integer'],
            'selectedPeriodId' => ['required', 'integer'],
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $classroom = $this->resolveSelectedClassroom();
        $subject = $this->resolveSelectedSubject($classroom);
        $period = $this->resolveSelectedPeriod();

        if (! $classroom || ! $subject || ! $period) {
            $this->showConfirmImportModal = false;
            session()->flash('error', 'Kelas, mata pelajaran, atau periode rapor tidak valid.');

            return;
        }

        $import = new GradesImport(
            $period,
            $classroom,
            $subject,
            (int) Auth::id()
        );

        Excel::import($import, $this->excelFile->getRealPath());

        $this->importedCount = $import->importedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->showConfirmImportModal = false;
        $this->confirmFileName = '';
        $this->reset('excelFile');

        session()->flash('status', "Proses import selesai: {$import->importedCount} nilai disimpan untuk {$subject->name}.");
    }

    private function selectDefaultSubject(?Classroom $classroom): void
    {
        if (! $classroom) {
            $this->selectedSubjectId = null;

            return;
        }

        $this->selectedSubjectId = $classroom->curriculumSubjects()->first()?->subject_id;
    }

    private function resetImportFeedback(): void
    {
        $this->reset(['importedCount', 'skippedCount', 'importErrors']);
    }

    private function resolveSelectedClassroom(): ?Classroom
    {
        if (! $this->selectedClassroomId) {
            return null;
        }

        return Classroom::with(['students' => fn ($q) => $q->orderBy('name')])
            ->where('id', $this->selectedClassroomId)
            ->where('homeroom_teacher_id', Auth::id())
            ->first();
    }

    private function resolveSelectedSubject(?Classroom $classroom): ?Subject
    {
        if (! $classroom || ! $this->selectedSubjectId) {
            return null;
        }

        return $classroom->curriculumSubjects()
            ->firstWhere('subject_id', (int) $this->selectedSubjectId)
            ?->subject;
    }

    private function resolveSelectedPeriod(): ?ReportPeriod
    {
        return $this->selectedPeriodId ? ReportPeriod::find($this->selectedPeriodId) : null;
    }

    public function render()
    {
        $activeYear = AcademicYear::active();

        $classrooms = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)
                ->where('homeroom_teacher_id', Auth::id())
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get()
            : collect();

        $periods = $activeYear
            ? ReportPeriod::where('academic_year_id', $activeYear->id)->get()
            : collect();

        $selectedClassroom = $this->resolveSelectedClassroom();

        $subjects = $selectedClassroom
            ? $selectedClassroom->curriculumSubjects()
            : collect();

        $selectedSubject = $this->resolveSelectedSubject($selectedClassroom);
        $selectedPeriod = $this->resolveSelectedPeriod();

        $students = $selectedClassroom
            ? $selectedClassroom->studentsForPeriod($selectedPeriod)
            : collect();

        $gradesByStudent = ($selectedClassroom && $selectedSubject && $selectedPeriod)
            ? Grade::where('report_period_id', $selectedPeriod->id)
                ->where('classroom_id', $selectedClassroom->id)
                ->where('subject_id', $selectedSubject->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('livewire.homeroom.homeroom-grade-upload', [
            'activeYear' => $activeYear,
            'classrooms' => $classrooms,
            'periods' => $periods,
            'subjects' => $subjects,
            'selectedClassroom' => $selectedClassroom,
            'selectedSubject' => $selectedSubject,
            'selectedPeriod' => $selectedPeriod,
            'students' => $students,
            'gradesByStudent' => $gradesByStudent,
        ]);
    }
}
