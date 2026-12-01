<?php

namespace App\Exports;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GradeTemplateExport implements FromCollection, WithHeadings, WithMapping
{
    /** @var array<int, float|string> */
    private array $existingScores;

    public function __construct(
        private readonly Classroom $classroom,
        private readonly Subject $subject,
        private readonly ?ReportPeriod $period = null,
    ) {
        $this->existingScores = $this->period
            ? Grade::query()
                ->where('report_period_id', $this->period->id)
                ->where('classroom_id', $this->classroom->id)
                ->where('subject_id', $this->subject->id)
                ->pluck('score', 'student_id')
                ->all()
            : [];
    }

    public function collection(): Collection
    {
        return $this->period
            ? $this->classroom->studentsForPeriod($this->period)
            : $this->classroom->students()->active()->orderBy('name')->get();
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['nis', 'nama', 'nilai'];
    }

    /**
     * @return array<int, mixed>
     */
    public function map($student): array
    {
        $score = $this->existingScores[$student->id] ?? '';

        return [
            $student->nis,
            $student->name,
            $score !== '' ? (float) $score : '',
        ];
    }
}
