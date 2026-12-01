<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeLevelSubject extends Model
{
    protected $fillable = [
        'academic_year_id',
        'grade_level',
        'major_id',
        'subject_id',
        'is_elective',
        'custom_name',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'is_elective' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function displayName(): string
    {
        return $this->custom_name ?: $this->subject->name;
    }

    public function displayGroupName(): string
    {
        return $this->is_elective
            ? 'C. Mata Pelajaran Pilihan'
            : $this->subject->group_name;
    }
}
