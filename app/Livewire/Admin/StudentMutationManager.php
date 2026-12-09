<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\StudentMutation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Mutasi / Keluar Murid - Admin')]
class StudentMutationManager extends Component
{
    public bool $showFormModal = false;

    public ?int $editingId = null;

    public ?int $student_id = null;

    public string $mutation_type = Student::STATUS_MUTASI;

    public string $mutation_date = '';

    public ?int $report_period_id = null;

    public string $destination_school = '';

    public string $reason = '';

    public function mount(): void
    {
        $this->mutation_date = now()->format('Y-m-d');
        $this->report_period_id = ReportPeriod::active()?->id;
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'student_id', 'destination_school', 'reason']);
        $this->mutation_type = Student::STATUS_MUTASI;
        $this->mutation_date = now()->format('Y-m-d');
        $this->report_period_id = ReportPeriod::active()?->id;
        $this->showFormModal = true;
    }

    public function edit(int $id): void
    {
        $mutation = StudentMutation::findOrFail($id);
        $this->authorizeStudentAccess($mutation->student_id);

        $this->editingId = $mutation->id;
        $this->student_id = $mutation->student_id;
        $this->mutation_type = $mutation->mutation_type;
        $this->mutation_date = $mutation->mutation_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->report_period_id = $mutation->report_period_id;
        $this->destination_school = $mutation->destination_school ?? '';
        $this->reason = $mutation->reason ?? '';
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'student_id', 'destination_school', 'reason']);
        $this->showFormModal = false;
    }

    public function recordMutation(): void
    {
        $validated = $this->validate([
            'student_id' => ['required', 'exists:students,id'],
            'mutation_type' => ['required', 'in:keluar,mutasi'],
            'mutation_date' => ['required', 'date'],
            'report_period_id' => ['nullable', 'exists:report_periods,id'],
            'destination_school' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string'],
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $this->authorizeStudentAccess($student->id);

        $period = $validated['report_period_id']
            ? ReportPeriod::find($validated['report_period_id'])
            : ReportPeriod::active();

        $academicYearId = $period?->academic_year_id ?? AcademicYear::active()?->id;

        $classroomId = $academicYearId
            ? DB::table('classroom_student')
                ->where('academic_year_id', $academicYearId)
                ->where('student_id', $student->id)
                ->value('classroom_id')
            : null;

        DB::transaction(function () use ($student, $validated, $period, $academicYearId, $classroomId): void {
            $payload = [
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'report_period_id' => $period?->id,
                'classroom_id' => $classroomId,
                'mutation_type' => $validated['mutation_type'],
                'mutation_date' => $validated['mutation_date'],
                'destination_school' => trim((string) $validated['destination_school']) ?: null,
                'reason' => trim((string) $validated['reason']) ?: null,
                'recorded_by' => Auth::id(),
            ];

            if ($this->editingId) {
                StudentMutation::whereKey($this->editingId)->update($payload);
            } else {
                StudentMutation::create($payload);
            }

            $student->update([
                'status' => $validated['mutation_type'],
            ]);
        });

        $message = $this->editingId
            ? "Data mutasi murid {$student->name} berhasil diperbarui."
            : "Status murid {$student->name} berhasil diperbarui. Pada event rapor berikutnya murid tidak akan muncul di daftar kelas.";

        $this->closeModal();
        session()->flash('status', $message);
    }

    public function reactivate(int $studentId): void
    {
        $this->authorizeStudentAccess($studentId);
        $student = Student::findOrFail($studentId);
        $student->update(['status' => Student::STATUS_AKTIF]);

        session()->flash('status', "Murid {$student->name} diaktifkan kembali.");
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
            abort(403, 'Anda hanya dapat mengelola mutasi murid di kelas perwalian Anda.');
        }
    }

    public function render()
    {
        $activeYear = AcademicYear::active();
        $allowedStudentIds = $this->homeroomStudentIds($activeYear);

        $periods = ReportPeriod::query()
            ->with('academicYear')
            ->join('academic_years', 'report_periods.academic_year_id', '=', 'academic_years.id')
            ->select('report_periods.*')
            ->orderByDesc('academic_years.name')
            ->orderBy('report_periods.id')
            ->get();

        $activeStudents = Student::query()
            ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('id', $allowedStudentIds))
            ->where(function ($q): void {
                $q->where('status', Student::STATUS_AKTIF);
                if ($this->student_id) {
                    $q->orWhere('id', $this->student_id);
                }
            })
            ->orderBy('name')
            ->get();

        $mutations = StudentMutation::with(['student', 'classroom', 'reportPeriod.academicYear'])
            ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('student_id', $allowedStudentIds))
            ->latest('mutation_date')
            ->latest('id')
            ->get();

        return view('livewire.admin.student-mutation-manager', [
            'activeStudents' => $activeStudents,
            'periods' => $periods,
            'mutations' => $mutations,
        ]);
    }
}
