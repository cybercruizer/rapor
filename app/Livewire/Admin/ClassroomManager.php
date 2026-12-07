<?php

namespace App\Livewire\Admin;

use App\Exports\ClassroomTemplateExport;
use App\Imports\ClassroomsImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Kelas & Penempatan Murid - Admin')]
class ClassroomManager extends Component
{
    use WithFileUploads;

    public $excelFile = null;

    public ?int $createdCount = null;

    public ?int $updatedCount = null;

    public ?int $skippedCount = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public ?int $selectedYearId = null;

    public ?int $filterMajorId = null;

    public ?int $major_id = null;

    public int $grade_level = 10;

    public string $name = '';

    public string $phase = 'E';

    public ?int $homeroom_teacher_id = null;

    public ?int $managingClassroomId = null;

    public ?int $selectedStudentId = null;

    public function mount(): void
    {
        $this->selectedYearId = AcademicYear::active()?->id ?? AcademicYear::first()?->id;
    }

    public function updatedGradeLevel(int $value): void
    {
        $this->phase = $value === 10 ? 'E' : 'F';
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'name', 'homeroom_teacher_id', 'major_id']);
        $this->grade_level = 10;
        $this->phase = 'E';
        $this->showFormModal = true;
    }

    public function editClassroom(int $id): void
    {
        $classroom = Classroom::findOrFail($id);
        $this->editingId = $classroom->id;
        $this->major_id = $classroom->major_id;
        $this->grade_level = $classroom->grade_level;
        $this->name = $classroom->name;
        $this->phase = $classroom->phase;
        $this->homeroom_teacher_id = $classroom->homeroom_teacher_id;
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'name', 'homeroom_teacher_id', 'major_id']);
        $this->showFormModal = false;
    }

    public function createClassroom(): void
    {
        $this->validate([
            'selectedYearId' => ['required', 'exists:academic_years,id'],
            'major_id' => ['nullable', 'exists:majors,id'],
            'grade_level' => ['required', 'in:10,11,12'],
            'name' => ['required', 'string', 'max:50'],
            'phase' => ['required', 'string', 'max:5'],
            'homeroom_teacher_id' => ['nullable', 'exists:users,id'],
        ]);

        $payload = [
            'academic_year_id' => $this->selectedYearId,
            'major_id' => $this->major_id ?: null,
            'grade_level' => $this->grade_level,
            'name' => trim($this->name),
            'phase' => trim($this->phase),
            'homeroom_teacher_id' => $this->homeroom_teacher_id ?: null,
        ];

        if ($this->editingId) {
            Classroom::whereKey($this->editingId)->update($payload);
            session()->flash('status', 'Data kelas berhasil diperbarui.');
        } else {
            Classroom::create($payload);
            session()->flash('status', 'Kelas berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function manageStudents(int $classroomId): void
    {
        $this->managingClassroomId = $classroomId;
        $this->selectedStudentId = null;
    }

    public function assignStudent(): void
    {
        if (! $this->managingClassroomId || ! $this->selectedStudentId || ! $this->selectedYearId) {
            return;
        }

        DB::table('classroom_student')->updateOrInsert(
            [
                'academic_year_id' => $this->selectedYearId,
                'student_id' => $this->selectedStudentId,
            ],
            [
                'classroom_id' => $this->managingClassroomId,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $this->selectedStudentId = null;
        session()->flash('status', 'Murid berhasil ditempatkan ke kelas.');
    }

    public function removeStudent(int $studentId): void
    {
        if (! $this->managingClassroomId) {
            return;
        }

        DB::table('classroom_student')
            ->where('classroom_id', $this->managingClassroomId)
            ->where('student_id', $studentId)
            ->delete();
    }

    public function deleteClassroom(int $classroomId): void
    {
        Classroom::whereKey($classroomId)->delete();
        if ($this->managingClassroomId === $classroomId) {
            $this->managingClassroomId = null;
        }
        session()->flash('status', 'Kelas berhasil dihapus.');
    }

    public function downloadTemplate()
    {
        return Excel::download(new ClassroomTemplateExport(), 'template-data-kelas.xlsx');
    }

    public function importExcel(): void
    {
        $this->validate([
            'selectedYearId' => ['required', 'exists:academic_years,id'],
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new ClassroomsImport((int) $this->selectedYearId);
        Excel::import($import, $this->excelFile->getRealPath());

        $this->createdCount = $import->createdCount;
        $this->updatedCount = $import->updatedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->reset('excelFile');

        session()->flash(
            'status',
            "Import kelas selesai: {$import->createdCount} baru, {$import->updatedCount} diperbarui."
        );
    }

    public function render()
    {
        $classrooms = $this->selectedYearId
            ? Classroom::with(['major', 'homeroomTeacher', 'students'])
                ->where('academic_year_id', $this->selectedYearId)
                ->when($this->filterMajorId, fn ($q) => $q->where('major_id', $this->filterMajorId))
                ->orderBy('major_id')
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get()
            : collect();

        $managingClassroom = $this->managingClassroomId
            ? Classroom::with('students')->find($this->managingClassroomId)
            : null;

        $assignedStudentIds = $this->selectedYearId
            ? DB::table('classroom_student')
                ->where('academic_year_id', $this->selectedYearId)
                ->pluck('student_id')
                ->all()
            : [];

        $availableStudents = Student::active()->whereNotIn('id', $assignedStudentIds)->orderBy('name')->get();

        return view('livewire.admin.classroom-manager', [
            'years' => AcademicYear::orderByDesc('name')->get(),
            'majors' => Major::orderBy('code')->get(),
            'teachers' => User::where('is_active', true)->orderBy('name')->get(),
            'classrooms' => $classrooms,
            'managingClassroom' => $managingClassroom,
            'availableStudents' => $availableStudents,
        ]);
    }
}
