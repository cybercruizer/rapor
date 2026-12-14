<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Monitoring Presensi Seluruh Rombel - Admin')]
class AttendanceMonitor extends Component
{
    use WithPagination;

    public ?int $academicYearId = null;

    public string $gradeLevel = '';

    public string $classroomId = '';

    public string $statusFilter = '';

    public string $startDate = '';

    public string $endDate = '';

    public string $search = '';

    public function mount(): void
    {
        $this->academicYearId = AcademicYear::active()?->id;
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
    }

    public function updatedAcademicYearId(): void
    {
        $this->classroomId = '';
        $this->resetPage();
    }

    public function updatedGradeLevel(): void
    {
        $this->classroomId = '';
        $this->resetPage();
    }

    public function updatedClassroomId(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->gradeLevel = '';
        $this->classroomId = '';
        $this->statusFilter = '';
        $this->search = '';
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
        $this->resetPage();
    }

    public function render()
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        $classroomsQuery = Classroom::with('homeroomTeacher')
            ->when($this->academicYearId, fn ($q) => $q->where('academic_year_id', $this->academicYearId))
            ->when($this->gradeLevel !== '', fn ($q) => $q->where('grade_level', (int) $this->gradeLevel))
            ->orderBy('grade_level')
            ->orderBy('name');

        $classrooms = $classroomsQuery->get();

        $filteredClassrooms = $this->classroomId !== ''
            ? $classrooms->where('id', (int) $this->classroomId)->values()
            : $classrooms;

        $classroomIds = $filteredClassrooms->pluck('id')->all();

        $baseAttendanceQuery = Attendance::query()
            ->whereIn('classroom_id', $classroomIds !== [] ? $classroomIds : [0])
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->endDate))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->whereHas('student', function ($sq) use ($term): void {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });

        $summaryCounts = (clone $baseAttendanceQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totals = [
            'S' => (int) ($summaryCounts[Attendance::STATUS_SICK] ?? 0),
            'I' => (int) ($summaryCounts[Attendance::STATUS_PERMISSION] ?? 0),
            'A' => (int) ($summaryCounts[Attendance::STATUS_ALPHA] ?? 0),
        ];
        $totals['total'] = $totals['S'] + $totals['I'] + $totals['A'];

        $classroomStats = (clone $baseAttendanceQuery)
            ->selectRaw('classroom_id, status, COUNT(*) as total')
            ->groupBy('classroom_id', 'status')
            ->get()
            ->groupBy('classroom_id');

        $records = (clone $baseAttendanceQuery)
            ->with(['classroom', 'student', 'recorder'])
            ->orderByDesc('date')
            ->orderBy('classroom_id')
            ->paginate(20);

        return view('livewire.admin.attendance-monitor', [
            'academicYears' => $academicYears,
            'classrooms' => $classrooms,
            'filteredClassrooms' => $filteredClassrooms,
            'classroomStats' => $classroomStats,
            'totals' => $totals,
            'records' => $records,
        ]);
    }
}
