<?php

namespace App\Imports;

use App\Models\Classroom;
use App\Models\Major;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ClassroomsImport implements ToCollection, WithHeadingRow
{
    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        private readonly int $academicYearId,
    ) {}

    public function collection(Collection $rows): void
    {
        $majorsByCode = Major::all()->keyBy(fn (Major $m) => strtoupper(trim($m->code)));
        $teachersByEmail = User::all()->keyBy(fn (User $u) => strtolower(trim($u->email)));

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $name = trim((string) ($row['nama_kelas'] ?? $row['nama'] ?? ''));
            $rawLevel = strtoupper(trim((string) ($row['tingkat'] ?? '')));

            if ($name === '' && $rawLevel === '') {
                continue;
            }

            if ($name === '') {
                $this->errors[] = "Baris {$rowNumber}: Kolom nama_kelas kosong.";
                $this->skippedCount++;

                continue;
            }

            $gradeLevel = match ($rawLevel) {
                '10', 'X' => 10,
                '11', 'XI' => 11,
                '12', 'XII' => 12,
                default => null,
            };

            if ($gradeLevel === null) {
                $this->errors[] = "Baris {$rowNumber}: Tingkat '{$rawLevel}' tidak valid (gunakan 10/11/12 atau X/XI/XII).";
                $this->skippedCount++;

                continue;
            }

            $majorCode = strtoupper(trim((string) ($row['kode_jurusan'] ?? '')));
            $majorId = null;
            if ($majorCode !== '') {
                $major = $majorsByCode->get($majorCode);
                if (! $major) {
                    $this->errors[] = "Baris {$rowNumber}: Kode jurusan '{$majorCode}' tidak ditemukan.";
                    $this->skippedCount++;

                    continue;
                }
                $majorId = $major->id;
            }

            $homeroomEmail = strtolower(trim((string) ($row['email_wali_kelas'] ?? '')));
            $homeroomTeacherId = null;
            if ($homeroomEmail !== '') {
                $teacher = $teachersByEmail->get($homeroomEmail);
                if (! $teacher) {
                    $this->errors[] = "Baris {$rowNumber}: Email wali kelas '{$homeroomEmail}' tidak ditemukan.";
                    $this->skippedCount++;

                    continue;
                }
                $homeroomTeacherId = $teacher->id;
            }

            $phase = trim((string) ($row['fase'] ?? ''));
            if ($phase === '') {
                $phase = $gradeLevel === 10 ? 'E' : 'F';
            }

            $existing = Classroom::where('academic_year_id', $this->academicYearId)
                ->where('name', $name)
                ->first();

            Classroom::updateOrCreate(
                [
                    'academic_year_id' => $this->academicYearId,
                    'name' => $name,
                ],
                [
                    'major_id' => $majorId,
                    'grade_level' => $gradeLevel,
                    'phase' => $phase,
                    'homeroom_teacher_id' => $homeroomTeacherId,
                ]
            );

            if ($existing) {
                $this->updatedCount++;
            } else {
                $this->createdCount++;
            }
        }
    }
}
