<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GradeLevelSubject;
use App\Models\ReportPeriod;
use Illuminate\Support\Collection;

class LeggerService
{
    /**
     * Bangun data legger nilai per kelas dan periode rapor lengkap dengan jumlah, rata-rata, dan ranking.
     *
     * @return array{
     *     subjects: Collection<int, GradeLevelSubject>,
     *     rows: Collection<int, array<string, mixed>>
     * }
     */
    public function build(Classroom $classroom, ReportPeriod $period): array
    {
        $subjects = $classroom->curriculumSubjects();
        $students = $classroom->studentsForPeriod($period);

        $gradesByStudent = Grade::query()
            ->where('report_period_id', $period->id)
            ->where('classroom_id', $classroom->id)
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $rows) => $rows->keyBy('subject_id'));

        $rows = $students->map(function ($student) use ($subjects, $gradesByStudent): array {
            $studentGrades = $gradesByStudent->get($student->id, collect());
            $scores = [];
            $total = 0.0;
            $filledCount = 0;

            foreach ($subjects as $gls) {
                $grade = $studentGrades->get($gls->subject_id);
                if ($grade !== null) {
                    $score = (float) $grade->score;
                    $scores[$gls->subject_id] = $score;
                    $total += $score;
                    $filledCount++;
                } else {
                    $scores[$gls->subject_id] = null;
                }
            }

            $average = $filledCount > 0 ? round($total / $filledCount, 2) : 0.0;

            return [
                'student' => $student,
                'scores' => $scores,
                'total' => round($total, 2),
                'average' => $average,
                'filled_count' => $filledCount,
                'rank' => 0,
            ];
        });

        // Urutkan berdasarkan jumlah nilai tertinggi (tie-breaker: rata-rata, lalu nama)
        $sorted = $rows->sort(function (array $a, array $b): int {
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }
            if ($a['average'] !== $b['average']) {
                return $b['average'] <=> $a['average'];
            }

            return strcmp($a['student']->name, $b['student']->name);
        })->values();

        // Hitung ranking (standard competition ranking: 1, 2, 2, 4)
        $ranked = collect();
        $lastTotal = null;
        $lastRank = 0;

        foreach ($sorted as $index => $row) {
            $rank = ($lastTotal !== null && $row['total'] === $lastTotal)
                ? $lastRank
                : ($index + 1);

            $row['rank'] = $rank;
            $lastTotal = $row['total'];
            $lastRank = $rank;

            $ranked->push($row);
        }

        return [
            'subjects' => $subjects,
            'rows' => $ranked,
        ];
    }
}
