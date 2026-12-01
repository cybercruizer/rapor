<?php

namespace App\Imports;

use App\Models\Subject;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SubjectsImport implements ToCollection, WithHeadingRow
{
    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $code = strtoupper(trim((string) ($row['kode'] ?? $row['code'] ?? '')));
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));

            if ($code === '' && $name === '') {
                continue;
            }

            if ($code === '' || $name === '') {
                $this->errors[] = "Baris {$rowNumber}: Kolom kode dan nama wajib diisi.";
                $this->skippedCount++;

                continue;
            }

            $groupName = trim((string) ($row['kelompok'] ?? $row['group_name'] ?? ''));
            $summary = trim((string) ($row['ringkasan_kompetensi'] ?? $row['competency_summary'] ?? ''));

            $existing = Subject::where('code', $code)->first();

            Subject::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'group_name' => $groupName !== '' ? $groupName : 'A. Mata Pelajaran Umum',
                    'competency_summary' => $summary !== '' ? $summary : null,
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
