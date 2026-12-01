<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TeachersImport implements ToCollection, WithHeadingRow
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
            $name = trim((string) ($row['nama'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));

            if ($name === '' && $email === '') {
                continue;
            }

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->errors[] = "Baris {$rowNumber}: Email '{$email}' tidak valid atau kosong.";
                $this->skippedCount++;

                continue;
            }

            if ($name === '') {
                $this->errors[] = "Baris {$rowNumber}: Nama untuk email '{$email}' kosong.";
                $this->skippedCount++;

                continue;
            }

            $identityType = trim((string) ($row['jenis_identitas'] ?? ''));
            $nip = trim((string) ($row['nomor_identitas'] ?? $row['nip'] ?? ''));
            $password = trim((string) ($row['password'] ?? ''));

            $existing = User::where('email', $email)->first();

            $payload = [
                'name' => $name,
                'identity_type' => $identityType !== '' ? $identityType : 'NIP',
                'nip' => $nip !== '' && $nip !== '-' ? $nip : null,
                'is_admin' => $this->parseBool($row['admin'] ?? false, false),
                'is_active' => $this->parseBool($row['aktif'] ?? true, true),
            ];

            if ($password !== '') {
                $payload['password'] = $password;
            } elseif (! $existing) {
                $payload['password'] = 'password';
            }

            User::updateOrCreate(['email' => $email], $payload);

            if ($existing) {
                $this->updatedCount++;
            } else {
                $this->createdCount++;
            }
        }
    }

    private function parseBool(mixed $value, bool $default): bool
    {
        if ($value === null || trim((string) $value) === '') {
            return $default;
        }

        $str = strtolower(trim((string) $value));

        return in_array($str, ['1', 'true', 'ya', 'yes', 'y', 'aktif'], true);
    }
}
