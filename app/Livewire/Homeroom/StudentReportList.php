<?php

namespace App\Livewire\Homeroom;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use App\Models\StudentReport;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Kelola & Cetak Rapor - Wali Kelas')]
class StudentReportList extends Component
{
    public ?int $selectedClassroomId = null;

    public ?int $selectedPeriodId = null;

    public function mount(): void
    {
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();
        $this->selectedPeriodId = $activePeriod?->id;

        if ($activeYear) {
            $firstClassroom = Classroom::where('academic_year_id', $activeYear->id)
                ->where('homeroom_teacher_id', Auth::id())
                ->first();
            $this->selectedClassroomId = $firstClassroom?->id;
        }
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

        $selectedClassroom = $this->selectedClassroomId
            ? Classroom::with(['students' => fn ($q) => $q->orderBy('name')])
                ->where('id', $this->selectedClassroomId)
                ->where('homeroom_teacher_id', Auth::id())
                ->first()
            : null;

        $selectedPeriod = $this->selectedPeriodId ? ReportPeriod::find($this->selectedPeriodId) : null;
        $students = $selectedClassroom ? $selectedClassroom->studentsForPeriod($selectedPeriod) : collect();

        $totalSubjects = $selectedClassroom
            ? $selectedClassroom->curriculumSubjects()->count()
            : 0;

        $gradeCounts = ($selectedClassroom && $selectedPeriod)
            ? Grade::where('report_period_id', $selectedPeriod->id)
                ->where('classroom_id', $selectedClassroom->id)
                ->selectRaw('student_id, COUNT(*) as total')
                ->groupBy('student_id')
                ->pluck('total', 'student_id')
            : collect();

        $reportsByStudent = ($selectedClassroom && $selectedPeriod)
            ? StudentReport::where('report_period_id', $selectedPeriod->id)
                ->where('classroom_id', $selectedClassroom->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('livewire.homeroom.student-report-list', [
            'activeYear' => $activeYear,
            'classrooms' => $classrooms,
            'periods' => $periods,
            'selectedClassroom' => $selectedClassroom,
            'selectedPeriod' => $selectedPeriod,
            'students' => $students,
            'totalSubjects' => $totalSubjects,
            'gradeCounts' => $gradeCounts,
            'reportsByStudent' => $reportsByStudent,
        ]);
    }
}
