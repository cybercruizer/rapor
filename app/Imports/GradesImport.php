<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportPeriod;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GradesImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    private const UPSERT_CHUNK_SIZE = 250;

    /** @var Collection<string, Student>|null */
    private ?Collection $enrolledStudents = null;

    private int $processedRows = 0;

    public function __construct(
        private readonly ReportPeriod $period,
        private readonly Classroom $classroom,
        private readonly Subject $subject,
        private readonly int $uploadedBy,
    ) {}

    public function chunkSize(): int
    {
        return 500;
    }

    public function collection(Collection $rows): void
    {
        DB::connection()->disableQueryLog();

        if ($this->enrolledStudents === null) {
            $this->enrolledStudents = $this->classroom->students()
                ->get(['students.id', 'students.nis', 'students.name'])
                ->keyBy(fn (Student $student) => trim((string) $student->nis));
        }

        $now = now()->toDateTimeString();
        $upsertBuffer = [];

        foreach ($rows as $row) {
            $this->processedRows++;
            $rowNumber = $this->processedRows + 1; // Heading is row 1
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
            $student = $this->enrolledStudents->get($nis);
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

            $upsertBuffer[$student->id] = [
                'academic_year_id' => $this->period->academic_year_id,
                'report_period_id' => $this->period->id,
                'classroom_id' => $this->classroom->id,
                'subject_id' => $this->subject->id,
                'student_id' => $student->id,
                'score' => round($score, 2),
                'competency_description' => $this->buildCompetencyDescription($score),
                'uploaded_by' => $this->uploadedBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($upsertBuffer === []) {
            return;
        }

        $this->importedCount += count($upsertBuffer);

        DB::transaction(function () use ($upsertBuffer): void {
            foreach (array_chunk(array_values($upsertBuffer), self::UPSERT_CHUNK_SIZE) as $chunk) {
                Grade::upsert(
                    $chunk,
                    ['report_period_id', 'classroom_id', 'subject_id', 'student_id'],
                    ['academic_year_id', 'score', 'competency_description', 'uploaded_by', 'updated_at']
                );
            }
        });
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
