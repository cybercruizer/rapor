<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GradesImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        private readonly ReportPeriod $period,
        private readonly Classroom $classroom,
        private readonly Subject $subject,
        private readonly int $uploadedBy,
    ) {}

    public function collection(Collection $rows): void
    {
        $enrolledStudents = $this->classroom->students()
            ->get(['students.id', 'students.nis', 'students.name'])
            ->keyBy(fn (Student $student) => trim((string) $student->nis));

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // Heading is row 1
            $nis = trim((string) ($row['nis'] ?? ''));
            $rawScore = $row['nilai'] ?? null;

            if ($nis === '' && ($rawScore === null || $rawScore === '')) {
                continue;
            }

            if ($nis === '') {
                $this->errors[] = "Baris {$rowNumber}: Kolom NIS kosong.";
                $this->skippedCount++;

                continue;
            }

            /** @var Student|null $student */
            $student = $enrolledStudents->get($nis);
            if (! $student) {
                $this->errors[] = "Baris {$rowNumber}: NIS '{$nis}' tidak terdaftar di kelas {$this->classroom->name}.";
                $this->skippedCount++;

                continue;
            }

            if ($rawScore === null || trim((string) $rawScore) === '') {
                $this->skippedCount++;

                continue;
            }

            if (! is_numeric($rawScore)) {
                $this->errors[] = "Baris {$rowNumber}: Nilai untuk NIS '{$nis}' harus berupa angka.";
                $this->skippedCount++;

                continue;
            }

            $score = (float) $rawScore;
            if ($score < 0 || $score > 100) {
                $this->errors[] = "Baris {$rowNumber}: Nilai untuk NIS '{$nis}' harus di antara 0 sampai 100.";
                $this->skippedCount++;

                continue;
            }

            Grade::updateOrCreate(
                [
                    'report_period_id' => $this->period->id,
                    'classroom_id' => $this->classroom->id,
                    'subject_id' => $this->subject->id,
                    'student_id' => $student->id,
                ],
                [
                    'academic_year_id' => $this->period->academic_year_id,
                    'score' => round($score, 2),
                    'competency_description' => $this->buildCompetencyDescription($score),
                    'uploaded_by' => $this->uploadedBy,
                ]
            );

            $this->importedCount++;
        }
    }

    private function buildCompetencyDescription(float $score): string
    {
        return match (true) {
            $score > 89 => 'Mampu mengingat, mengetahui, menerapkan, menganalisis, dan mengevaluasi semua elemen pada Capaian Pembelajaran',
            $score > 79 => 'Mampu mengingat, mengetahui, menerapkan, menganalisis sebagian besar elemen pada Capaian Pembelajaran',
            $score >= 75 => 'Mampu mengingat, mengetahui sebagian kompetensi dasar,tetapi kurang bisa menerapkan, menganalisis dan mengevaluasi beberapa elemen pada Capaian Pembelajaran',
            $score > 0 => 'BELUM TUNTAS',
            default => '0',
        };
    }
}
