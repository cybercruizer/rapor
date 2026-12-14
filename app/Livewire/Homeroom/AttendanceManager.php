<?php

namespace App\Livewire\Homeroom;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Presensi Murid - Wali Kelas')]
class AttendanceManager extends Component
{
    public ?int $selectedClassroomId = null;

    public string $activeTab = 'input';

    public string $date = '';

    public string $startDate = '';

    public string $endDate = '';

    public string $search = '';

    /** @var array<int, array{status: string, note: string}> */
    public array $entries = [];

    public function mount(): void
    {
        $this->date = now()->format('Y-m-d');
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');

        $activeYear = AcademicYear::active();
        if ($activeYear) {
            $firstClassroom = Classroom::where('academic_year_id', $activeYear->id)
                ->where('homeroom_teacher_id', Auth::id())
                ->orderBy('grade_level')
                ->orderBy('name')
                ->first();
            $this->selectedClassroomId = $firstClassroom?->id;
        }

        $this->loadEntries();
    }

    public function updatedSelectedClassroomId(): void
    {
        $this->loadEntries();
    }

    public function updatedDate(): void
    {
        $this->loadEntries();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['input', 'recap'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function loadEntries(): void
    {
        $this->entries = [];
        $classroom = $this->resolveHomeroomClassroom();

        if (! $classroom || ! $this->date) {
            return;
        }

        $students = $classroom->students()->orderBy('name')->get();
        $existing = Attendance::where('classroom_id', $classroom->id)
            ->whereDate('date', $this->date)
            ->get()
            ->keyBy('student_id');

        foreach ($students as $student) {
            $record = $existing->get($student->id);
            $this->entries[$student->id] = [
                'status' => $record?->status ?? '',
                'note' => $record?->note ?? '',
            ];
        }
    }

    public function saveAttendance(): void
    {
        $classroom = $this->resolveHomeroomClassroom();
        abort_unless($classroom !== null, 403, 'Anda tidak memiliki akses ke kelas ini.');

        $this->validate([
            'date' => ['required', 'date'],
            'entries.*.status' => ['nullable', 'in:,S,I,A'],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $studentIds = $classroom->students()->pluck('students.id')->all();

        DB::transaction(function () use ($classroom, $studentIds): void {
            foreach ($studentIds as $studentId) {
                $entry = $this->entries[$studentId] ?? ['status' => '', 'note' => ''];
                $status = trim((string) ($entry['status'] ?? ''));
                $note = trim((string) ($entry['note'] ?? ''));

                $existing = Attendance::where('classroom_id', $classroom->id)
                    ->where('student_id', $studentId)
                    ->whereDate('date', $this->date)
                    ->first();

                if (in_array($status, [Attendance::STATUS_SICK, Attendance::STATUS_PERMISSION, Attendance::STATUS_ALPHA], true)) {
                    $payload = [
                        'status' => $status,
                        'note' => $note !== '' ? $note : null,
                        'recorded_by' => Auth::id(),
                    ];

                    if ($existing) {
                        $existing->update($payload);
                    } else {
                        Attendance::create($payload + [
                            'classroom_id' => $classroom->id,
                            'student_id' => $studentId,
                            'date' => $this->date,
                        ]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                }
            }
        });

        $this->loadEntries();
        session()->flash('status', 'Presensi tanggal '.$this->date.' untuk kelas '.$classroom->name.' berhasil disimpan.');
    }

    private function resolveHomeroomClassroom(): ?Classroom
    {
        if (! $this->selectedClassroomId) {
            return null;
        }

        return Classroom::where('id', $this->selectedClassroomId)
            ->where('homeroom_teacher_id', Auth::id())
            ->first();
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

        $selectedClassroom = $this->resolveHomeroomClassroom();

        $students = $selectedClassroom
            ? $selectedClassroom->students()
                ->when($this->search !== '', function ($query): void {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term): void {
                        $q->where('name', 'like', $term)
                            ->orWhere('nis', 'like', $term);
                    });
                })
                ->orderBy('name')
                ->get()
            : collect();

        $recapByStudent = collect();
        $recapTotals = ['S' => 0, 'I' => 0, 'A' => 0, 'total' => 0];

        if ($selectedClassroom && $this->startDate && $this->endDate) {
            $records = Attendance::where('classroom_id', $selectedClassroom->id)
                ->whereBetween('date', [$this->startDate, $this->endDate])
                ->orderBy('date')
                ->get();

            $recapTotals = [
                'S' => $records->where('status', Attendance::STATUS_SICK)->count(),
                'I' => $records->where('status', Attendance::STATUS_PERMISSION)->count(),
                'A' => $records->where('status', Attendance::STATUS_ALPHA)->count(),
                'total' => $records->count(),
            ];

            $recapByStudent = $records->groupBy('student_id')->map(function (Collection $items): array {
                return [
                    'S' => $items->where('status', Attendance::STATUS_SICK)->count(),
                    'I' => $items->where('status', Attendance::STATUS_PERMISSION)->count(),
                    'A' => $items->where('status', Attendance::STATUS_ALPHA)->count(),
                    'total' => $items->count(),
                    'details' => $items,
                ];
            });
        }

        $dailySummary = [
            'S' => collect($this->entries)->where('status', Attendance::STATUS_SICK)->count(),
            'I' => collect($this->entries)->where('status', Attendance::STATUS_PERMISSION)->count(),
            'A' => collect($this->entries)->where('status', Attendance::STATUS_ALPHA)->count(),
        ];

        return view('livewire.homeroom.attendance-manager', [
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'students' => $students,
            'recapByStudent' => $recapByStudent,
            'recapTotals' => $recapTotals,
            'dailySummary' => $dailySummary,
        ]);
    }
}
