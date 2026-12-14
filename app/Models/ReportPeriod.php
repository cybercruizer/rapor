<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ReportPeriod extends Model
{
    public const SEMESTER_GASAL = 'gasal';

    public const SEMESTER_GENAP = 'genap';

    public const TYPE_TENGAH_SEMESTER = 'tengah_semester';

    public const TYPE_AKHIR_SEMESTER = 'akhir_semester';

    protected $fillable = [
        'academic_year_id',
        'semester',
        'report_type',
        'is_active',
        'report_place',
        'report_date',
        'biodata_dates',
        'margin_top',
        'margin_right',
        'margin_bottom',
        'margin_left',
        'layout_breaks',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'report_date' => 'date',
            'biodata_dates' => 'array',
            'margin_top' => 'integer',
            'margin_right' => 'integer',
            'margin_bottom' => 'integer',
            'margin_left' => 'integer',
            'layout_breaks' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function layoutConfig(): array
    {
        $breaks = $this->layout_breaks ?? [];

        return [
            'margin_top' => $this->margin_top ?? 14,
            'margin_right' => $this->margin_right ?? 16,
            'margin_bottom' => $this->margin_bottom ?? 20,
            'margin_left' => $this->margin_left ?? 16,
            'break_after_subject_no' => isset($breaks['break_after_subject_no']) && $breaks['break_after_subject_no'] !== ''
                ? (int) $breaks['break_after_subject_no']
                : null,
            'before_cocurricular' => (bool) ($breaks['before_cocurricular'] ?? false),
            'before_extracurricular' => (bool) ($breaks['before_extracurricular'] ?? false),
            'before_attendance' => (bool) ($breaks['before_attendance'] ?? false),
            'before_signature' => (bool) ($breaks['before_signature'] ?? false),
            'show_header_title' => (bool) ($breaks['show_header_title'] ?? true),
            'show_header_meta' => (bool) ($breaks['show_header_meta'] ?? true),
            'custom_header_title' => isset($breaks['custom_header_title']) && trim((string) $breaks['custom_header_title']) !== ''
                ? trim((string) $breaks['custom_header_title'])
                : null,
            'custom_header_subtitle' => isset($breaks['custom_header_subtitle']) && trim((string) $breaks['custom_header_subtitle']) !== ''
                ? trim((string) $breaks['custom_header_subtitle'])
                : null,
            'group_order' => is_array($breaks['group_order'] ?? null)
                ? array_values(array_filter($breaks['group_order'], fn ($g) => is_string($g) && trim($g) !== ''))
                : [],
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function studentReports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    public function isOddSemester(): bool
    {
        return $this->semester === self::SEMESTER_GASAL;
    }

    public function isEvenSemester(): bool
    {
        return $this->semester === self::SEMESTER_GENAP;
    }

    /**
     * Hitung nomor semester (1-6) berdasarkan tingkat kelas (10-12) dan gasal/genap.
     */
    public function semesterNumber(?int $gradeLevel = null): int
    {
        $base = max(0, (($gradeLevel ?? 10) - 10)) * 2;

        return $base + ($this->isOddSemester() ? 1 : 2);
    }

    /**
     * Terbilang nomor semester dalam bahasa Indonesia (Satu - Enam).
     */
    public function semesterWord(?int $gradeLevel = null): string
    {
        $words = [
            1 => 'Satu',
            2 => 'Dua',
            3 => 'Tiga',
            4 => 'Empat',
            5 => 'Lima',
            6 => 'Enam',
        ];

        $number = $this->semesterNumber($gradeLevel);

        return $words[$number] ?? (string) $number;
    }

    public function isMidterm(): bool
    {
        return $this->report_type === self::TYPE_TENGAH_SEMESTER;
    }

    public function isFinal(): bool
    {
        return $this->report_type === self::TYPE_AKHIR_SEMESTER;
    }

    /**
     * Rapor semester gasal tidak menampilkan tanda tangan Kepala Sekolah.
     */
    public function requiresPrincipalSignature(): bool
    {
        return $this->isEvenSemester();
    }

    /**
     * Keterangan naik kelas / tidak naik kelas ditampilkan pada rapor semester genap.
     */
    public function supportsPromotion(): bool
    {
        return $this->isEvenSemester();
    }

    public function label(): string
    {
        $type = $this->isMidterm() ? 'Tengah Semester' : 'Akhir Semester';
        $semester = $this->isOddSemester() ? 'Gasal' : 'Genap';

        return "{$type} {$semester}";
    }

    public function chronologicalOrder(): int
    {
        $semesterOffset = $this->isOddSemester() ? 0 : 2;
        $typeOffset = $this->isMidterm() ? 1 : 2;

        return $semesterOffset + $typeOffset;
    }

    /**
     * Ambil tanggal cetak biodata sesuai tingkat kelas, dengan fallback ke tanggal cetak rapor.
     */
    public function biodataDateForGradeLevel(?int $gradeLevel = null): ?Carbon
    {
        $dates = $this->biodata_dates ?? [];
        $key = $gradeLevel !== null ? (string) $gradeLevel : null;

        if ($key !== null && ! empty($dates[$key])) {
            return Carbon::parse($dates[$key]);
        }

        return $this->report_date;
    }

    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }
}
