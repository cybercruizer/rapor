<?php

namespace App\Livewire\Admin;

use App\Exports\StudentTemplateExport;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Data Murid - Admin')]
class StudentManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $excelFile = null;

    public ?int $createdCount = null;

    public ?int $updatedCount = null;

    public ?int $skippedCount = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $search = '';

    public string $statusFilter = '';

    public ?int $majorFilter = null;

    public ?int $classroomFilter = null;

    public string $nis = '';

    public string $nisn = '';

    public string $name = '';

    public string $status = Student::STATUS_AKTIF;

    public string $birth_place = '';

    public string $birth_date = '';

    public string $gender = 'Laki-laki';

    public string $religion = 'Islam';

    public string $family_status = 'Anak';

    public string $child_order = '1';

    public string $previous_school = '';

    public string $diploma_year = '';

    public string $diploma_number = '';

    public string $accepted_class = 'X';

    public string $accepted_date = '';

    public string $address = '';

    public string $village = '';

    public string $district = '';

    public string $city = '';

    public string $province = '';

    public string $phone = '';

    public string $father_name = '';

    public string $mother_name = '';

    public string $father_job = '';

    public string $mother_job = '';

    public string $parent_street = '';

    public string $parent_village = '';

    public string $parent_district = '';

    public string $parent_city = '';

    public string $parent_province = '';

    public string $parent_phone = '';

    public string $guardian_name = '';

    public string $guardian_job = '';

    public string $guardian_address = '';

    public string $guardian_phone = '';

    public function edit(int $id): void
    {
        $this->authorizeStudentAccess($id);

        $s = Student::findOrFail($id);
        $this->editingId = $s->id;
        $this->nis = $s->nis;
        $this->nisn = $s->nisn ?? '';
        $this->name = $s->name;
        $this->status = $s->status ?? Student::STATUS_AKTIF;
        $this->birth_place = $s->birth_place ?? '';
        $this->birth_date = $s->birth_date?->format('Y-m-d') ?? '';
        $this->gender = $s->gender ?? 'Laki-laki';
        $this->religion = $s->religion ?? 'Islam';
        $this->family_status = $s->family_status ?? 'Anak';
        $this->child_order = $s->child_order ?? '1';
        $this->previous_school = $s->previous_school ?? '';
        $this->diploma_year = $s->diploma_year ?? '';
        $this->diploma_number = $s->diploma_number ?? '';
        $this->accepted_class = $s->accepted_class ?? 'X';
        $this->accepted_date = $s->accepted_date?->format('Y-m-d') ?? '';
        $this->address = $s->address ?? '';
        $this->village = $s->village ?? '';
        $this->district = $s->district ?? '';
        $this->city = $s->city ?? '';
        $this->province = $s->province ?? '';
        $this->phone = $s->phone ?? '';
        $this->father_name = $s->father_name ?? '';
        $this->mother_name = $s->mother_name ?? '';
        $this->father_job = $s->father_job ?? '';
        $this->mother_job = $s->mother_job ?? '';
        $this->parent_street = $s->parent_street ?? '';
        $this->parent_village = $s->parent_village ?? '';
        $this->parent_district = $s->parent_district ?? '';
        $this->parent_city = $s->parent_city ?? '';
        $this->parent_province = $s->parent_province ?? '';
        $this->parent_phone = $s->parent_phone ?? '';
        $this->guardian_name = $s->guardian_name ?? '';
        $this->guardian_job = $s->guardian_job ?? '';
        $this->guardian_address = $s->guardian_address ?? '';
        $this->guardian_phone = $s->guardian_phone ?? '';
        $this->showFormModal = true;
    }

    public function openCreateModal(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->showFormModal = false;
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId', 'nis', 'nisn', 'name', 'birth_place', 'birth_date',
            'previous_school', 'diploma_year', 'diploma_number', 'accepted_date',
            'address', 'village', 'district', 'city', 'province', 'phone',
            'father_name', 'mother_name', 'father_job', 'mother_job',
            'parent_street', 'parent_village', 'parent_district', 'parent_city', 'parent_province', 'parent_phone',
            'guardian_name', 'guardian_job', 'guardian_address', 'guardian_phone',
        ]);
        $this->gender = 'Laki-laki';
        $this->religion = 'Islam';
        $this->status = Student::STATUS_AKTIF;
        $this->family_status = 'Anak';
        $this->child_order = '1';
        $this->accepted_class = 'X';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($this->editingId)],
            'nisn' => ['nullable', 'string', 'max:30', Rule::unique('students', 'nisn')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:aktif,keluar,mutasi'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Laki-laki,Perempuan'],
            'religion' => ['nullable', 'string', 'max:30'],
            'family_status' => ['nullable', 'string', 'max:50'],
            'child_order' => ['nullable', 'string', 'max:10'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'diploma_year' => ['nullable', 'string', 'max:10'],
            'diploma_number' => ['nullable', 'string', 'max:50'],
            'accepted_class' => ['nullable', 'string', 'max:20'],
            'accepted_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'father_job' => ['nullable', 'string', 'max:100'],
            'mother_job' => ['nullable', 'string', 'max:100'],
            'parent_street' => ['nullable', 'string', 'max:255'],
            'parent_village' => ['nullable', 'string', 'max:100'],
            'parent_district' => ['nullable', 'string', 'max:100'],
            'parent_city' => ['nullable', 'string', 'max:100'],
            'parent_province' => ['nullable', 'string', 'max:100'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_job' => ['nullable', 'string', 'max:100'],
            'guardian_address' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['nisn'] = $validated['nisn'] ?: null;
        $validated['birth_date'] = $validated['birth_date'] ?: null;
        $validated['accepted_date'] = $validated['accepted_date'] ?: null;

        if ($this->editingId) {
            $this->authorizeStudentAccess($this->editingId);
            Student::whereKey($this->editingId)->update($validated);
            session()->flash('status', 'Data murid berhasil diperbarui.');
        } else {
            abort_unless(Auth::user()->isAdmin(), 403);
            Student::create($validated);
            session()->flash('status', 'Murid baru berhasil ditambahkan.');
        }

        $this->resetForm();
        $this->showFormModal = false;
    }

    public function delete(int $id): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        Student::whereKey($id)->delete();
        session()->flash('status', 'Data murid berhasil dihapus.');
    }

    public function downloadTemplate()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        return Excel::download(new StudentTemplateExport(), 'template-data-murid.xlsx');
    }

    public function importExcel(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $this->validate([
            'excelFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        $import = new StudentsImport();
        Excel::import($import, $this->excelFile->getRealPath());

        $this->createdCount = $import->createdCount;
        $this->updatedCount = $import->updatedCount;
        $this->skippedCount = $import->skippedCount;
        $this->importErrors = $import->errors;
        $this->reset('excelFile');

        session()->flash(
            'status',
            "Import selesai: {$import->createdCount} murid baru, {$import->updatedCount} diperbarui."
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMajorFilter(): void
    {
        $this->classroomFilter = null;
        $this->resetPage();
    }

    public function updatingClassroomFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<int, int>|null
     */
    private function homeroomStudentIds(?AcademicYear $activeYear): ?array
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return null;
        }

        if (! $activeYear) {
            return [];
        }

        $classroomIds = Classroom::where('academic_year_id', $activeYear->id)
            ->where('homeroom_teacher_id', $user->id)
            ->pluck('id');

        if ($classroomIds->isEmpty()) {
            return [];
        }

        return DB::table('classroom_student')
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('classroom_id', $classroomIds)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function authorizeStudentAccess(int $studentId): void
    {
        $allowedIds = $this->homeroomStudentIds(AcademicYear::active());
        if ($allowedIds !== null && ! in_array($studentId, $allowedIds, true)) {
            abort(403, 'Anda hanya dapat mengedit data murid di kelas perwalian Anda.');
        }
    }

    public function render()
    {
        $user = Auth::user();
        $activeYear = AcademicYear::active();
        $allowedStudentIds = $this->homeroomStudentIds($activeYear);

        $majors = $user->isAdmin() ? Major::orderBy('code')->get() : collect();
        $classrooms = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)
                ->when(! $user->isAdmin(), fn ($q) => $q->where('homeroom_teacher_id', $user->id))
                ->when($user->isAdmin() && $this->majorFilter, fn ($q) => $q->where('major_id', $this->majorFilter))
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get()
            : collect();

        $students = Student::query()
            ->with([
                'classrooms' => fn ($q) => $q
                    ->when($activeYear, fn ($cq) => $cq->where('classroom_student.academic_year_id', $activeYear->id))
                    ->with('major'),
            ])
            ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('id', $allowedStudentIds))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->classroomFilter && $activeYear, function ($q) use ($activeYear): void {
                $q->whereHas('classrooms', function ($cq) use ($activeYear): void {
                    $cq->where('classrooms.id', $this->classroomFilter)
                        ->where('classroom_student.academic_year_id', $activeYear->id);
                });
            })
            ->when($this->majorFilter && ! $this->classroomFilter && $activeYear, function ($q) use ($activeYear): void {
                $q->whereHas('classrooms', function ($cq) use ($activeYear): void {
                    $cq->where('classrooms.major_id', $this->majorFilter)
                        ->where('classroom_student.academic_year_id', $activeYear->id);
                });
            })
            ->when($this->search, function ($query): void {
                $query->where(function ($sub): void {
                    $sub->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nis', 'like', '%'.$this->search.'%')
                        ->orWhere('nisn', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.student-manager', [
            'isAdmin' => $user->isAdmin(),
            'students' => $students,
            'majors' => $majors,
            'classrooms' => $classrooms,
        ]);
    }
}
