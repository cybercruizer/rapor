<?php

namespace App\Livewire\Homeroom;

use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\StudentExtracurricular;
use App\Models\StudentReport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Input Data Rapor Murid - Wali Kelas')]
class StudentNonAcademicForm extends Component
{
    public Classroom $classroom;

    public ReportPeriod $period;

    public Student $student;

    public string $cocurricular_notes = '';

    public int $sick_days = 0;

    public int $permission_days = 0;

    public int $absent_days = 0;

    public string $homeroom_notes = '';

    public string $promotion_status = '';

    public string $promotion_note = '';

    /** @var array<int, array{name: string, score: string, description: string}> */
    public array $extracurriculars = [];

    public function mount(Classroom $classroom, ReportPeriod $period, Student $student): void
    {
        if ((int) $classroom->homeroom_teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda bukan wali kelas untuk kelas ini.');
        }

        $this->classroom = $classroom;
        $this->period = $period;
        $this->student = $student;

        $report = StudentReport::with('extracurriculars')
            ->where('report_period_id', $period->id)
            ->where('student_id', $student->id)
            ->first();

        if ($report) {
            $this->cocurricular_notes = $report->cocurricular_notes ?? '';
            $this->sick_days = $report->sick_days;
            $this->permission_days = $report->permission_days;
            $this->absent_days = $report->absent_days;
            $this->homeroom_notes = $report->homeroom_notes ?? '';
            $this->promotion_status = $report->promotion_status ?? '';
            $this->promotion_note = $report->promotion_note ?? '';
            $this->extracurriculars = $report->extracurriculars
                ->map(fn ($ekskul) => [
                    'name' => $ekskul->name,
                    'score' => $ekskul->score ?? '',
                    'description' => $ekskul->description ?? '',
                ])
                ->all();
        }
    }

    public function addExtracurricular(): void
    {
        $this->extracurriculars[] = ['name' => '', 'score' => '', 'description' => ''];
    }

    public function removeExtracurricular(int $index): void
    {
        unset($this->extracurriculars[$index]);
        $this->extracurriculars = array_values($this->extracurriculars);
    }

    public function save(): void
    {
        $rules = [
            'cocurricular_notes' => ['nullable', 'string'],
            'sick_days' => ['required', 'integer', 'min:0'],
            'permission_days' => ['required', 'integer', 'min:0'],
            'absent_days' => ['required', 'integer', 'min:0'],
            'homeroom_notes' => ['nullable', 'string'],
            'extracurriculars.*.name' => ['nullable', 'string', 'max:255'],
            'extracurriculars.*.score' => ['nullable', 'string', 'max:30'],
            'extracurriculars.*.description' => ['nullable', 'string'],
        ];

        if ($this->period->supportsPromotion()) {
            $rules['promotion_status'] = ['nullable', 'in:,naik_kelas,tidak_naik_kelas,lulus,tidak_lulus'];
            $rules['promotion_note'] = ['nullable', 'string', 'max:255'];
        }

        $this->validate($rules);

        DB::transaction(function (): void {
            $report = StudentReport::updateOrCreate(
                [
                    'report_period_id' => $this->period->id,
                    'student_id' => $this->student->id,
                ],
                [
                    'academic_year_id' => $this->period->academic_year_id,
                    'classroom_id' => $this->classroom->id,
                    'cocurricular_notes' => $this->cocurricular_notes ?: null,
                    'sick_days' => $this->sick_days,
                    'permission_days' => $this->permission_days,
                    'absent_days' => $this->absent_days,
                    'homeroom_notes' => $this->homeroom_notes ?: null,
                    'promotion_status' => $this->period->supportsPromotion() ? ($this->promotion_status ?: null) : null,
                    'promotion_note' => $this->period->supportsPromotion() ? ($this->promotion_note ?: null) : null,
                ]
            );

            $report->extracurriculars()->delete();

            foreach ($this->extracurriculars as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $score = trim((string) ($item['score'] ?? ''));
                $description = trim((string) ($item['description'] ?? ''));
                $finalDescription = $description !== ''
                    ? $description
                    : "Aktif mengikuti kegiatan {$name}".($score !== '' ? " dengan nilai {$score}." : '.');

                StudentExtracurricular::create([
                    'student_report_id' => $report->id,
                    'name' => $name,
                    'score' => $score !== '' ? $score : null,
                    'description' => $finalDescription,
                ]);
            }

            $this->extracurriculars = $report->fresh('extracurriculars')->extracurriculars
                ->map(fn ($ekskul) => [
                    'name' => $ekskul->name,
                    'score' => $ekskul->score ?? '',
                    'description' => $ekskul->description ?? '',
                ])
                ->all();
        });

        session()->flash('status', 'Data pelengkap rapor murid berhasil disimpan.');
    }

    public function render()
    {
        $masterExtracurriculars = Extracurricular::where('academic_year_id', $this->period->academic_year_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        return view('livewire.homeroom.student-non-academic-form', [
            'masterExtracurriculars' => $masterExtracurriculars,
        ]);
    }
}
