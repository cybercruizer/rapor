<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\GradeLevelSubject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penugasan Guru Mapel - Admin')]
class TeachingAssignmentManager extends Component
{
    public ?int $selectedYearId = null;

    public ?int $classroom_id = null;

    public ?int $subject_id = null;

    public ?int $teacher_id = null;

    public function mount(): void
    {
        $this->selectedYearId = AcademicYear::active()?->id ?? AcademicYear::first()?->id;
    }

    public function updatedClassroomId(): void
    {
        $this->subject_id = null;
    }

    public function save(): void
    {
        $this->validate([
            'selectedYearId' => ['required', 'exists:academic_years,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:users,id'],
        ]);

        TeachingAssignment::updateOrCreate(
            [
                'classroom_id' => $this->classroom_id,
                'subject_id' => $this->subject_id,
            ],
            [
                'academic_year_id' => $this->selectedYearId,
                'teacher_id' => $this->teacher_id,
            ]
        );

        $this->reset(['subject_id', 'teacher_id']);
        session()->flash('status', 'Penugasan guru mapel berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        TeachingAssignment::whereKey($id)->delete();
        session()->flash('status', 'Penugasan guru mapel dihapus.');
    }

    public function render()
    {
        $classrooms = $this->selectedYearId
            ? Classroom::where('academic_year_id', $this->selectedYearId)->orderBy('grade_level')->orderBy('name')->get()
            : collect();

        $selectedClassroom = $this->classroom_id ? Classroom::find($this->classroom_id) : null;

        $availableSubjects = ($this->selectedYearId && $selectedClassroom)
            ? $selectedClassroom->curriculumSubjects()
            : collect();

        $assignments = $this->selectedYearId
            ? TeachingAssignment::with(['classroom', 'subject', 'teacher'])
                ->where('academic_year_id', $this->selectedYearId)
                ->get()
            : collect();

        return view('livewire.admin.teaching-assignment-manager', [
            'years' => AcademicYear::orderByDesc('name')->get(),
            'classrooms' => $classrooms,
            'availableSubjects' => $availableSubjects,
            'teachers' => User::where('is_active', true)->orderBy('name')->get(),
            'assignments' => $assignments,
        ]);
    }
}
