<?php

namespace App\Exports;

use App\Models\Classroom;
use App\Models\ReportPeriod;
use App\Services\LeggerService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LeggerExport implements FromArray, WithHeadings, WithTitle
{
    /** @var array{subjects: \Illuminate\Support\Collection, rows: \Illuminate\Support\Collection} */
    private array $legger;

    public function __construct(
        private readonly Classroom $classroom,
        private readonly ReportPeriod $period,
    ) {
        $this->legger = app(LeggerService::class)->build($this->classroom, $this->period);
    }

    public function title(): string
    {
        return substr($this->classroom->name, 0, 31);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $subjectHeaders = $this->legger['subjects']
            ->map(fn ($gls) => $gls->displayName())
            ->all();

        return array_merge(
            ['Ranking', 'NIS', 'Nama Murid'],
            $subjectHeaders,
            ['Jumlah', 'Rata-rata']
        );
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->legger['rows']->map(function (array $row): array {
            $subjectValues = $this->legger['subjects']
                ->map(function ($gls) use ($row) {
                    $score = $row['scores'][$gls->subject_id] ?? null;

                    return $score !== null ? $score : '-';
                })
                ->all();

            return array_merge(
                [$row['rank'], $row['student']->nis, $row['student']->name],
                $subjectValues,
                [$row['total'], $row['average']]
            );
        })->all();
    }
}
