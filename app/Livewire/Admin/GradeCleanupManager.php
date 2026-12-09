<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Hapus Nilai - Admin')]
class GradeCleanupManager extends Component
{
    public ?int $selectedYearId = null;

    public ?int $selectedPeriodId = null;

    public ?int $selectedClassroomId = null;

    public ?int $selectedSubjectId = null;

    public function mount(): void
    {
        $activeYear = AcademicYear::active() ?? AcademicYear::orderByDesc('name')->first();
        $this->selectedYearId = $activeYear?->id;
    }

    public function updatedSelectedYearId(): void
    {
        $this->selectedPeriodId = null;
        $this->selectedClassroomId = null;
    }

    public function deleteFiltered(): void
    {
        if (! $this->selectedYearId) {
            return;
        }

        $deleted = DB::transaction(fn () => $this->filteredGradesQuery()->delete());

        session()->flash('status', "Berhasil menghapus {$deleted} data nilai.");
    }

    public function deleteGroup(int $periodId, int $classroomId, int $subjectId): void
    {
        if (! $this->selectedYearId) {
            return;
        }

        $deleted = DB::transaction(function () use ($periodId, $classroomId, $subjectId): int {
            return Grade::query()
                ->where('academic_year_id', $this->selectedYearId)
                ->where('report_period_id', $periodId)
                ->where('classroom_id', $classroomId)
                ->where('subject_id', $subjectId)
                ->delete();
        });

        session()->flash('status', "Berhasil menghapus {$deleted} data nilai pada kelompok terpilih.");
    }

    private function filteredGradesQuery()
    {
        return Grade::query()
            ->where('grades.academic_year_id', $this->selectedYearId)
            ->when($this->selectedPeriodId, fn ($q) => $q->where('grades.report_period_id', $this->selectedPeriodId))
            ->when($this->selectedClassroomId, fn ($q) => $q->where('grades.classroom_id', $this->selectedClassroomId))
            ->when($this->selectedSubjectId, fn ($q) => $q->where('grades.subject_id', $this->selectedSubjectId));
    }

    public function render()
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $periods = $this->selectedYearId
            ? ReportPeriod::where('academic_year_id', $this->selectedYearId)->get()
            : collect();
        $classrooms = $this->selectedYearId
            ? Classroom::where('academic_year_id', $this->selectedYearId)->orderBy('grade_level')->orderBy('name')->get()
            : collect();
        $subjects = Subject::orderBy('name')->get();

        $groupedGrades = $this->selectedYearId
            ? $this->filteredGradesQuery()
                ->join('report_periods', 'grades.report_period_id', '=', 'report_periods.id')
                ->join('classrooms', 'grades.classroom_id', '=', 'classrooms.id')
                ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
                ->selectRaw('
                    grades.report_period_id,
                    grades.classroom_id,
                    grades.subject_id,
                    report_periods.semester,
                    report_periods.report_type,
                    classrooms.name as classroom_name,
                    subjects.code as subject_code,
                    subjects.name as subject_name,
                    COUNT(grades.id) as total_grades
                ')
                ->groupBy(
                    'grades.report_period_id',
                    'grades.classroom_id',
                    'grades.subject_id',
                    'report_periods.semester',
                    'report_periods.report_type',
                    'classrooms.name',
                    'subjects.code',
                    'subjects.name'
                )
                ->orderBy('classrooms.name')
                ->orderBy('subjects.name')
                ->get()
            : collect();

        $totalMatchingGrades = (int) $groupedGrades->sum('total_grades');

        return view('livewire.admin.grade-cleanup-manager', [
            'years' => $years,
            'periods' => $periods,
            'classrooms' => $classrooms,
            'subjects' => $subjects,
            'groupedGrades' => $groupedGrades,
            'totalMatchingGrades' => $totalMatchingGrades,
        ]);
    }
}
