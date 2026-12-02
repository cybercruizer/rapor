<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard - Sistem Rapor SMK')]
class Dashboard extends Component
{
    public ?int $selectedPeriodId = null;

    public function mount(): void
    {
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();

        $this->selectedPeriodId = $activePeriod?->id
            ?? ($activeYear ? $activeYear->reportPeriods()->value('id') : null);
    }

    public function render()
    {
        $user = Auth::user();
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();

        $periods = $activeYear
            ? ReportPeriod::where('academic_year_id', $activeYear->id)->get()
            : collect();

        $selectedPeriod = $this->selectedPeriodId
            ? $periods->firstWhere('id', $this->selectedPeriodId) ?? ReportPeriod::find($this->selectedPeriodId)
            : $activePeriod;

        $classroomAverages = collect();
        $subjectAverages = collect();

        if ($activeYear) {
            $teacherClassroomIds = $user->isAdmin()
                ? null
                : $user->homeroomClassrooms()
                    ->where('academic_year_id', $activeYear->id)
                    ->pluck('id')
                    ->merge(
                        $user->teachingAssignments()
                            ->where('academic_year_id', $activeYear->id)
                            ->pluck('classroom_id')
                    )
                    ->unique()
                    ->values();

            $teacherSubjectIds = $user->isAdmin()
                ? null
                : $user->teachingAssignments()
                    ->where('academic_year_id', $activeYear->id)
                    ->pluck('subject_id')
                    ->unique()
                    ->values();

            if ($selectedPeriod) {
                $classroomQuery = Grade::query()
                    ->join('classrooms', 'grades.classroom_id', '=', 'classrooms.id')
                    ->where('grades.academic_year_id', $activeYear->id)
                    ->where('grades.report_period_id', $selectedPeriod->id);

                if ($teacherClassroomIds !== null) {
                    $classroomQuery->whereIn('grades.classroom_id', $teacherClassroomIds);
                }

                $classroomAverages = $classroomQuery
                    ->selectRaw('classrooms.id, classrooms.name as classroom_name, ROUND(AVG(grades.score), 2) as avg_score, COUNT(grades.id) as grade_count')
                    ->groupBy('classrooms.id', 'classrooms.name')
                    ->orderBy('classrooms.name')
                    ->get();
            }

            $subjectQuery = Grade::query()
                ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
                ->where('grades.academic_year_id', $activeYear->id);

            if (! $user->isAdmin()) {
                $homeroomClassIds = $user->homeroomClassrooms()
                    ->where('academic_year_id', $activeYear->id)
                    ->pluck('id');

                $subjectQuery->where(function ($q) use ($teacherSubjectIds, $homeroomClassIds): void {
                    $q->whereIn('grades.subject_id', $teacherSubjectIds ?? [])
                        ->orWhereIn('grades.classroom_id', $homeroomClassIds);
                });
            }

            $subjectAverages = $subjectQuery
                ->selectRaw('subjects.id, subjects.code as subject_code, subjects.name as subject_name, ROUND(AVG(grades.score), 2) as avg_score, COUNT(grades.id) as grade_count')
                ->groupBy('subjects.id', 'subjects.code', 'subjects.name')
                ->orderByDesc('avg_score')
                ->get();
        }

        return view('livewire.dashboard', [
            'user' => $user,
            'activeYear' => $activeYear,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'classroomAverages' => $classroomAverages,
            'subjectAverages' => $subjectAverages,
            'studentCount' => Student::count(),
            'subjectCount' => Subject::count(),
            'classroomCount' => $activeYear
                ? Classroom::where('academic_year_id', $activeYear->id)->count()
                : 0,
            'assignmentCount' => $activeYear
                ? $user->teachingAssignments()->where('academic_year_id', $activeYear->id)->count()
                : 0,
            'homeroomCount' => $activeYear
                ? $user->homeroomClassrooms()->where('academic_year_id', $activeYear->id)->count()
                : 0,
        ]);
    }
}
