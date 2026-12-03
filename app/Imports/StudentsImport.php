<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class StudentsImport implements ToCollection
{
    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    private const INDONESIAN_MONTHS = [
        'januari' => 1,
        'februari' => 2,
        'maret' => 3,
        'april' => 4,
        'mei' => 5,
        'juni' => 6,
        'juli' => 7,
        'agustus' => 8,
        'september' => 9,
        'oktober' => 10,
        'november' => 11,
        'desember' => 12,
    ];

    public function collection(Collection $rows): void
    {
        $headerIndex = $this->detectHeaderRowIndex($rows);
        if ($headerIndex === null) {
            $this->errors[] = 'Format header kolom tidak dikenali (pastikan terdapat kolom NAMA dan NIS).';

            return;
        }

        $activeYear = AcademicYear::active();
        $classrooms = $activeYear
            ? Classroom::query()
                ->where('academic_year_id', $activeYear->id)
                ->get()
                ->keyBy(fn (Classroom $classroom) => strtolower($classroom->name))
            : collect();

        foreach ($rows->slice($headerIndex + 1) as $index => $row) {
            $rowNumber = $index + 1;
            $name = $this->clean($row[1] ?? null); // B: NAMA
            $nis = $this->clean($row[2] ?? null);  // C: NIS

            if ($name === null && $nis === null) {
                continue;
            }

            if ($nis === null) {
                $this->errors[] = "Baris {$rowNumber}: Kolom NIS kosong.";
                $this->skippedCount++;

                continue;
            }

            if ($name === null) {
                $this->errors[] = "Baris {$rowNumber}: Kolom NAMA untuk NIS '{$nis}' kosong.";
                $this->skippedCount++;

                continue;
            }

            $classroomName = $this->clean($row[31] ?? null); // AF: Rombel
            $classroom = null;
            if ($classroomName !== null) {
                if (! $activeYear) {
                    $this->errors[] = "Baris {$rowNumber}: Tidak ada tahun ajaran aktif untuk penempatan rombel.";
                    $this->skippedCount++;

                    continue;
                }

                $classroom = $classrooms->get(strtolower($classroomName));
                if (! $classroom) {
                    $this->errors[] = "Baris {$rowNumber}: Rombel '{$classroomName}' tidak ditemukan pada tahun ajaran aktif.";
                    $this->skippedCount++;

                    continue;
                }
            }

            $nisn = $this->clean($row[3] ?? null); // D: NISN
            $existingStudent = Student::where('nis', $nis)->first();

            if ($nisn !== null) {
                $nisnConflict = Student::where('nisn', $nisn)
                    ->when($existingStudent, fn ($q) => $q->where('id', '!=', $existingStudent->id))
                    ->exists();

                if ($nisnConflict) {
                    $this->errors[] = "Baris {$rowNumber}: NISN '{$nisn}' sudah digunakan oleh murid lain.";
                    $this->skippedCount++;

                    continue;
                }
            }

            $previousSchool = $this->clean($row[12] ?? null) ?? $this->clean($row[30] ?? null); // M or AE

            $payload = [
                'nisn' => $nisn,
                'name' => $name,
                'gender' => $this->normalizeGender($this->clean($row[4] ?? null)), // E
                'birth_place' => $this->clean($row[5] ?? null),                    // F
                'birth_date' => $this->parseDate($row[6] ?? null),                 // G
                'religion' => $this->clean($row[7] ?? null),                       // H
                'family_status' => $this->clean($row[8] ?? null),                  // I
                'child_order' => $this->clean($row[9] ?? null),                    // J
                'address' => $this->clean($row[10] ?? null),                       // K
                'phone' => $this->clean($row[11] ?? null),                         // L
                'previous_school' => $previousSchool,                              // M / AE
                'accepted_class' => $this->clean($row[13] ?? null),                // N
                'accepted_date' => $this->parseDate($row[14] ?? null),             // O
                'father_name' => $this->clean($row[15] ?? null),                   // P
                'mother_name' => $this->clean($row[16] ?? null),                   // Q
                'parent_street' => $this->clean($row[17] ?? null),                 // R
                'parent_phone' => $this->clean($row[18] ?? null),                  // S
                'father_job' => $this->clean($row[19] ?? null),                    // T
                'mother_job' => $this->clean($row[20] ?? null),                    // U
                'guardian_name' => $this->clean($row[21] ?? null),                 // V
                'guardian_address' => $this->clean($row[22] ?? null),              // W
                'guardian_job' => $this->clean($row[23] ?? null),                  // X
                'guardian_phone' => $this->clean($row[24] ?? null),                // Y
                'diploma_year' => $this->clean($row[28] ?? null),                  // AC
                'diploma_number' => $this->clean($row[29] ?? null),                // AD
            ];

            DB::transaction(function () use ($nis, $payload, $classroom, $activeYear): void {
                $student = Student::updateOrCreate(['nis' => $nis], $payload);

                if ($classroom && $activeYear) {
                    DB::table('classroom_student')->updateOrInsert(
                        [
                            'academic_year_id' => $activeYear->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'classroom_id' => $classroom->id,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            });

            if ($existingStudent) {
                $this->updatedCount++;
            } else {
                $this->createdCount++;
            }
        }
    }

    private function detectHeaderRowIndex(Collection $rows): ?int
    {
        foreach ($rows->take(5) as $index => $row) {
            $colB = strtoupper(trim((string) ($row[1] ?? '')));
            $colC = strtoupper(trim((string) ($row[2] ?? '')));

            if ($colB === 'NAMA' && $colC === 'NIS') {
                return (int) $index;
            }
        }

        return null;
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-') {
            return null;
        }

        return $str;
    }

    private function normalizeGender(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $lower = strtolower($value);

        return match (true) {
            str_contains($lower, 'laki') || $lower === 'l' => 'Laki-laki',
            str_contains($lower, 'perempuan') || $lower === 'p' => 'Perempuan',
            default => $value,
        };
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $str = $this->clean($value);
        if ($str === null) {
            return null;
        }

        // Handle Indonesian dates such as "7 Desember 2009" or "14 Juli 2025"
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $str, $matches)) {
            $day = (int) $matches[1];
            $monthName = strtolower($matches[2]);
            $year = (int) $matches[3];
            $month = self::INDONESIAN_MONTHS[$monthName] ?? null;

            if ($month && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }
}
