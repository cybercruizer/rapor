<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\Classroom;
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
    public function render()
    {
        $user = Auth::user();
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();

        return view('livewire.dashboard', [
            'user' => $user,
            'activeYear' => $activeYear,
            'activePeriod' => $activePeriod,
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
