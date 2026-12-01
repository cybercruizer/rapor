<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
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
            StudentMutation::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'report_period_id' => $period?->id,
                'classroom_id' => $classroomId,
                'mutation_type' => $validated['mutation_type'],
                'mutation_date' => $validated['mutation_date'],
                'destination_school' => trim((string) $validated['destination_school']) ?: null,
                'reason' => trim((string) $validated['reason']) ?: null,
                'recorded_by' => Auth::id(),
            ]);

            $student->update([
                'status' => $validated['mutation_type'],
            ]);
        });

        $this->reset(['student_id', 'destination_school', 'reason']);
        $this->mutation_type = Student::STATUS_MUTASI;
        $this->mutation_date = now()->format('Y-m-d');

        session()->flash('status', "Status murid {$student->name} berhasil diperbarui. Pada event rapor berikutnya murid tidak akan muncul di daftar kelas.");
    }

    public function reactivate(int $studentId): void
    {
        $student = Student::findOrFail($studentId);
        $student->update(['status' => Student::STATUS_AKTIF]);

        session()->flash('status', "Murid {$student->name} diaktifkan kembali.");
    }

    public function render()
    {
        $activeYear = AcademicYear::active();
        $periods = $activeYear
            ? ReportPeriod::where('academic_year_id', $activeYear->id)->get()
            : ReportPeriod::with('academicYear')->get();

        $activeStudents = Student::active()->orderBy('name')->get();
        $mutations = StudentMutation::with(['student', 'classroom', 'reportPeriod.academicYear'])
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
