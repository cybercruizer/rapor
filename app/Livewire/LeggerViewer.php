<?php

namespace App\Livewire;

use App\Exports\LeggerExport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\ReportPeriod;
use App\Services\LeggerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Legger Nilai - Sistem Rapor SMK')]
class LeggerViewer extends Component
{
    public ?int $selectedYearId = null;

    public ?int $selectedPeriodId = null;

    public ?int $filterMajorId = null;

    public ?int $filterGradeLevel = null;

    public ?int $selectedClassroomId = null;

    public function mount(): void
    {
        $activeYear = AcademicYear::active() ?? AcademicYear::orderByDesc('name')->first();
        $activePeriod = ReportPeriod::active();

        $this->selectedYearId = $activeYear?->id;
        $this->selectedPeriodId = ($activePeriod && $activePeriod->academic_year_id === $this->selectedYearId)
            ? $activePeriod->id
            : ($activeYear ? $activeYear->reportPeriods()->value('id') : null);

        $this->selectFirstAvailableClassroom();
    }

    public function updatedSelectedYearId(): void
    {
        $this->selectedPeriodId = $this->selectedYearId
            ? ReportPeriod::where('academic_year_id', $this->selectedYearId)->value('id')
            : null;
        $this->selectFirstAvailableClassroom();
    }

    public function updatedFilterMajorId(): void
    {
        $this->selectFirstAvailableClassroom();
    }

    public function updatedFilterGradeLevel(): void
    {
        $this->selectFirstAvailableClassroom();
    }

    public function downloadExcel()
    {
        $classroom = $this->resolveSelectedClassroom();
        $period = $this->resolveSelectedPeriod();

        if (! $classroom || ! $period) {
            session()->flash('error', 'Pilih kelas dan periode rapor terlebih dahulu.');

            return null;
        }

        $filename = sprintf(
            'legger-%s-%s-%s.xlsx',
            Str::slug($classroom->name),
            Str::slug($period->academicYear->name),
            Str::slug($period->label())
        );

        return Excel::download(new LeggerExport($classroom, $period), $filename);
    }

    private function selectFirstAvailableClassroom(): void
    {
        $this->selectedClassroomId = $this->classroomQuery()->value('id');
    }

    private function classroomQuery()
    {
        $user = Auth::user();

        return Classroom::query()
            ->when($this->selectedYearId, fn ($q) => $q->where('academic_year_id', $this->selectedYearId))
            ->when(! $user->isAdmin(), fn ($q) => $q->where('homeroom_teacher_id', $user->id))
            ->when($user->isAdmin() && $this->filterMajorId, fn ($q) => $q->where('major_id', $this->filterMajorId))
            ->when($user->isAdmin() && $this->filterGradeLevel, fn ($q) => $q->where('grade_level', $this->filterGradeLevel))
            ->orderBy('grade_level')
            ->orderBy('name');
    }

    private function resolveSelectedClassroom(): ?Classroom
    {
        if (! $this->selectedClassroomId) {
            return null;
        }

        $user = Auth::user();
        $classroom = Classroom::with(['major', 'homeroomTeacher'])->find($this->selectedClassroomId);

        if (! $classroom) {
            return null;
        }

        if (! $user->isAdmin() && (int) $classroom->homeroom_teacher_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat melihat legger kelas perwalian Anda sendiri.');
        }

        return $classroom;
    }

    private function resolveSelectedPeriod(): ?ReportPeriod
    {
        return $this->selectedPeriodId
            ? ReportPeriod::with('academicYear')->find($this->selectedPeriodId)
            : null;
    }

    public function render(LeggerService $leggerService)
    {
        $user = Auth::user();
        $years = AcademicYear::orderByDesc('name')->get();
        $periods = $this->selectedYearId
            ? ReportPeriod::where('academic_year_id', $this->selectedYearId)->get()
            : collect();
        $majors = $user->isAdmin() ? Major::orderBy('code')->get() : collect();
        $classrooms = $this->classroomQuery()->get();

        $selectedClassroom = $this->resolveSelectedClassroom();
        $selectedPeriod = $this->resolveSelectedPeriod();

        $legger = ($selectedClassroom && $selectedPeriod)
            ? $leggerService->build($selectedClassroom, $selectedPeriod)
            : ['subjects' => collect(), 'rows' => collect()];

        return view('livewire.legger-viewer', [
            'user' => $user,
            'years' => $years,
            'periods' => $periods,
            'majors' => $majors,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'selectedPeriod' => $selectedPeriod,
            'subjects' => $legger['subjects'],
            'rows' => $legger['rows'],
        ]);
    }
}
