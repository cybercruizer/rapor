<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentReport extends Model
{
    public const PROMOTION_NAIK = 'naik_kelas';

    public const PROMOTION_TIDAK_NAIK = 'tidak_naik_kelas';

    public const PROMOTION_LULUS = 'lulus';

    public const PROMOTION_TIDAK_LULUS = 'tidak_lulus';

    protected $fillable = [
        'academic_year_id',
        'report_period_id',
        'classroom_id',
        'student_id',
        'cocurricular_notes',
        'sick_days',
        'permission_days',
        'absent_days',
        'homeroom_notes',
        'promotion_status',
        'promotion_note',
    ];

    protected function casts(): array
    {
        return [
            'sick_days' => 'integer',
            'permission_days' => 'integer',
            'absent_days' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function reportPeriod(): BelongsTo
    {
        return $this->belongsTo(ReportPeriod::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function extracurriculars(): HasMany
    {
        return $this->hasMany(StudentExtracurricular::class);
    }
}
