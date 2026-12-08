<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_KELUAR = 'keluar';

    public const STATUS_MUTASI = 'mutasi';

    protected $fillable = [
        'nis',
        'nisn',
        'name',
        'status',
        'birth_place',
        'birth_date',
        'gender',
        'religion',
        'family_status',
        'child_order',
        'previous_school',
        'diploma_year',
        'diploma_number',
        'accepted_class',
        'accepted_date',
        'address',
        'village',
        'district',
        'city',
        'province',
        'phone',
        'father_name',
        'mother_name',
        'father_job',
        'mother_job',
        'parent_street',
        'parent_village',
        'parent_district',
        'parent_city',
        'parent_province',
        'parent_phone',
        'guardian_name',
        'guardian_job',
        'guardian_address',
        'guardian_phone',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'accepted_date' => 'date',
        ];
    }

    public static function uppercaseName(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : mb_strtoupper($trimmed, 'UTF-8');
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::uppercaseName($value),
        );
    }

    protected function fatherName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::uppercaseName($value),
        );
    }

    protected function motherName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::uppercaseName($value),
        );
    }

    protected function guardianName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::uppercaseName($value),
        );
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'classroom_student')
            ->withPivot('academic_year_id')
            ->withTimestamps();
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function studentReports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(StudentMutation::class);
    }

    public function latestMutation(): HasOne
    {
        return $this->hasOne(StudentMutation::class)->latestOfMany();
    }

    public function scopeActive($query)
    {
        return $query->where('students.status', self::STATUS_AKTIF);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    /**
     * Cek apakah murid sudah keluar/mutasi sebelum event rapor periode tertentu.
     */
    public function isMutatedBeforePeriod(?ReportPeriod $period): bool
    {
        if ($this->isActive()) {
            return false;
        }

        if (! $period) {
            return true;
        }

        $mutation = $this->relationLoaded('latestMutation')
            ? $this->latestMutation
            : $this->latestMutation()->with(['academicYear', 'reportPeriod'])->first();

        if (! $mutation) {
            return true;
        }

        $periodYearName = $period->academicYear?->name ?? '';
        $mutationYearName = $mutation->academicYear?->name ?? '';

        if ($mutationYearName !== '' && $periodYearName !== '') {
            if ($mutationYearName < $periodYearName) {
                return true;
            }
            if ($mutationYearName > $periodYearName) {
                return false;
            }
        }

        if ($mutation->reportPeriod) {
            return $mutation->reportPeriod->chronologicalOrder() < $period->chronologicalOrder();
        }

        if ($period->report_date) {
            return $mutation->mutation_date->lte($period->report_date);
        }

        return true;
    }
}
