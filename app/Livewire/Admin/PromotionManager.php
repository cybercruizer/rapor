<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Models\StudentReport;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Kenaikan Kelas - Admin')]
class PromotionManager extends Component
{
    public ?int $sourceYearId = null;

    public ?int $sourceClassroomId = null;

    public ?int $targetYearId = null;

    public ?int $targetClassroomId = null;

    /** @var array<int, int> */
    public array $selectedStudentIds = [];

    public function mount(): void
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $activeYear = AcademicYear::active();

        $this->sourceYearId = $activeYear?->id ?? $years->first()?->id;
        $this->targetYearId = $years->firstWhere('id', '!=', $this->sourceYearId)?->id ?? $this->sourceYearId;

        if ($this->sourceYearId) {
            $this->sourceClassroomId = Classroom::where('academic_year_id', $this->sourceYearId)
                ->orderBy('grade_level')
                ->orderBy('name')
                ->value('id');
        }

        if ($this->targetYearId) {
            $this->targetClassroomId = Classroom::where('academic_year_id', $this->targetYearId)
                ->orderBy('grade_level')
                ->orderBy('name')
                ->value('id');
        }

        $this->autoSelectEligibleStudents();
    }

    public function updatedSourceYearId(): void
    {
        $this->sourceClassroomId = Classroom::where('academic_year_id', $this->sourceYearId)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->value('id');
        $this->autoSelectEligibleStudents();
    }

    public function updatedSourceClassroomId(): void
    {
        $this->autoSelectEligibleStudents();
    }

    public function updatedTargetYearId(): void
    {
        $this->targetClassroomId = Classroom::where('academic_year_id', $this->targetYearId)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->value('id');
    }

    public function selectAll(): void
    {
        if (! $this->sourceClassroomId) {
            return;
        }

        $this->selectedStudentIds = Classroom::find($this->sourceClassroomId)
            ?->students()
            ->pluck('students.id')
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];
    }

    public function clearSelection(): void
    {
        $this->selectedStudentIds = [];
    }

    public function autoSelectEligibleStudents(): void
    {
        $this->selectedStudentIds = [];

        if (! $this->sourceYearId || ! $this->sourceClassroomId) {
            return;
        }

        $classroom = Classroom::with('students')->find($this->sourceClassroomId);
        if (! $classroom) {
            return;
        }

        $genapPeriodId = ReportPeriod::where('academic_year_id', $this->sourceYearId)
            ->where('semester', ReportPeriod::SEMESTER_GENAP)
            ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
            ->value('id');

        if (! $genapPeriodId) {
            return;
        }

        $activeStudentIds = $classroom->students()->active()->pluck('students.id');

        $eligibleIds = StudentReport::where('report_period_id', $genapPeriodId)
            ->where('classroom_id', $classroom->id)
            ->whereIn('student_id', $activeStudentIds)
            ->where('promotion_status', StudentReport::PROMOTION_NAIK)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->selectedStudentIds = $eligibleIds;
    }

    public function promote(): void
    {
        $this->validate([
            'sourceClassroomId' => ['required', 'exists:classrooms,id'],
            'targetYearId' => ['required', 'exists:academic_years,id'],
            'targetClassroomId' => ['required', 'exists:classrooms,id', 'different:sourceClassroomId'],
            'selectedStudentIds' => ['required', 'array', 'min:1'],
        ], [
            'targetClassroomId.different' => 'Kelas tujuan harus berbeda dengan kelas asal.',
            'selectedStudentIds.required' => 'Pilih minimal 1 murid untuk diproses naik kelas.',
        ]);

        DB::transaction(function (): void {
            foreach ($this->selectedStudentIds as $studentId) {
                DB::table('classroom_student')->updateOrInsert(
                    [
                        'academic_year_id' => $this->targetYearId,
                        'student_id' => (int) $studentId,
                    ],
                    [
                        'classroom_id' => $this->targetClassroomId,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        $count = count($this->selectedStudentIds);
        session()->flash('status', "{$count} murid berhasil ditempatkan ke kelas tujuan.");
    }

    public function render()
    {
        $years = AcademicYear::orderByDesc('name')->get();

        $sourceClassrooms = $this->sourceYearId
            ? Classroom::where('academic_year_id', $this->sourceYearId)->orderBy('grade_level')->orderBy('name')->get()
            : collect();

        $targetClassrooms = $this->targetYearId
            ? Classroom::where('academic_year_id', $this->targetYearId)->orderBy('grade_level')->orderBy('name')->get()
            : collect();

        $sourceClassroom = $this->sourceClassroomId
            ? Classroom::with(['students' => fn ($q) => $q->orderBy('name')])->find($this->sourceClassroomId)
            : null;

        $genapPeriodId = $this->sourceYearId
            ? ReportPeriod::where('academic_year_id', $this->sourceYearId)
                ->where('semester', ReportPeriod::SEMESTER_GENAP)
                ->where('report_type', ReportPeriod::TYPE_AKHIR_SEMESTER)
                ->value('id')
            : null;

        $reportsByStudent = ($genapPeriodId && $sourceClassroom)
            ? StudentReport::where('report_period_id', $genapPeriodId)
                ->where('classroom_id', $sourceClassroom->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('livewire.admin.promotion-manager', [
            'years' => $years,
            'sourceClassrooms' => $sourceClassrooms,
            'targetClassrooms' => $targetClassrooms,
            'sourceClassroom' => $sourceClassroom,
            'reportsByStudent' => $reportsByStudent,
        ]);
    }
}
