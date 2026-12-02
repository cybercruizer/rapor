<?php

namespace App\Livewire\Extracurricular;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ReportPeriod;
use App\Models\StudentExtracurricular;
use App\Models\StudentReport;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Input Ekstrakurikuler - Sistem Rapor SMK')]
class ExtracurricularManager extends Component
{
    public ?int $selectedPeriodId = null;

    public ?int $selectedClassroomId = null;

    public string $extracurricularName = '';

    /** @var array<int, array{score: string, description: string}> */
    public array $entries = [];

    public function mount(): void
    {
        $activeYear = AcademicYear::active();
        $activePeriod = ReportPeriod::active();
        $this->selectedPeriodId = $activePeriod?->id;

        if ($activeYear) {
            $this->selectedClassroomId = Classroom::where('academic_year_id', $activeYear->id)
                ->orderBy('grade_level')
                ->orderBy('name')
                ->value('id');

            $this->extracurricularName = Extracurricular::where('academic_year_id', $activeYear->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->value('name') ?? '';
        }

        $this->loadEntries();
    }

    public function updatedSelectedPeriodId(): void
    {
        $this->loadEntries();
    }

    public function updatedSelectedClassroomId(): void
    {
        $this->loadEntries();
    }

    public function updatedExtracurricularName(): void
    {
        $this->loadEntries();
    }

    public function loadEntries(): void
    {
        $this->entries = [];
        $name = trim($this->extracurricularName);

        if (! $this->selectedPeriodId || ! $this->selectedClassroomId || $name === '') {
            return;
        }

        $classroom = Classroom::with(['students' => fn ($q) => $q->orderBy('name')])
            ->find($this->selectedClassroomId);

        if (! $classroom) {
            return;
        }

        $reports = StudentReport::with(['extracurriculars' => fn ($q) => $q->where('name', $name)])
            ->where('report_period_id', $this->selectedPeriodId)
            ->where('classroom_id', $classroom->id)
            ->get()
            ->keyBy('student_id');

        foreach ($classroom->students as $student) {
            $ekskul = $reports->get($student->id)?->extracurriculars->first();
            $this->entries[$student->id] = [
                'score' => $ekskul?->score ?? '',
                'description' => $ekskul?->description ?? '',
            ];
        }
    }

    public function save(): void
    {
        $this->validate([
            'selectedPeriodId' => ['required', 'exists:report_periods,id'],
            'selectedClassroomId' => ['required', 'exists:classrooms,id'],
            'extracurricularName' => ['required', 'string', 'max:255'],
        ]);

        $period = ReportPeriod::findOrFail($this->selectedPeriodId);
        $classroom = Classroom::findOrFail($this->selectedClassroomId);
        $name = trim($this->extracurricularName);

        DB::transaction(function () use ($period, $classroom, $name): void {
            foreach ($this->entries as $studentId => $row) {
                $score = trim((string) ($row['score'] ?? ''));
                $description = trim((string) ($row['description'] ?? ''));

                $report = StudentReport::where('report_period_id', $period->id)
                    ->where('student_id', $studentId)
                    ->first();

                if ($score === '' && $description === '') {
                    if ($report) {
                        $report->extracurriculars()->where('name', $name)->delete();
                    }

                    continue;
                }

                if (! $report) {
                    $report = StudentReport::create([
                        'academic_year_id' => $period->academic_year_id,
                        'report_period_id' => $period->id,
                        'classroom_id' => $classroom->id,
                        'student_id' => (int) $studentId,
                    ]);
                }

                $finalDescription = $description !== ''
                    ? $description
                    : "Aktif mengikuti kegiatan {$name}".($score !== '' ? " dengan nilai {$score}." : '.');

                StudentExtracurricular::updateOrCreate(
                    [
                        'student_report_id' => $report->id,
                        'name' => $name,
                    ],
                    [
                        'score' => $score !== '' ? $score : null,
                        'description' => $finalDescription,
                    ]
                );
            }
        });

        $this->loadEntries();
        session()->flash('status', "Nilai ekstrakurikuler {$name} berhasil disimpan dan otomatis tampil di rapor murid terkait.");
    }

    public function render()
    {
        $activeYear = AcademicYear::active();

        $periods = $activeYear
            ? ReportPeriod::where('academic_year_id', $activeYear->id)->get()
            : collect();

        $classrooms = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get()
            : collect();

        $selectedClassroom = $this->selectedClassroomId
            ? Classroom::with(['students' => fn ($q) => $q->orderBy('name')])->find($this->selectedClassroomId)
            : null;

        $masterNames = $activeYear
            ? Extracurricular::where('academic_year_id', $activeYear->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name')
            : collect();

        $existingNames = $masterNames->isNotEmpty()
            ? $masterNames
            : StudentExtracurricular::query()
                ->select('name')
                ->distinct()
                ->orderBy('name')
                ->pluck('name');

        $selectedPeriod = $this->selectedPeriodId ? ReportPeriod::find($this->selectedPeriodId) : null;
        $students = $selectedClassroom
            ? $selectedClassroom->studentsForPeriod($selectedPeriod)
            : collect();

        return view('livewire.extracurricular.extracurricular-manager', [
            'activeYear' => $activeYear,
            'periods' => $periods,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'students' => $students,
            'existingNames' => $existingNames,
            'hasMasterExtracurriculars' => $masterNames->isNotEmpty(),
        ]);
    }
}
