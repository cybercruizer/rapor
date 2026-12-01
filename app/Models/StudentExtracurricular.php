<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentExtracurricular extends Model
{
    protected $fillable = [
        'student_report_id',
        'name',
        'score',
        'description',
    ];

    public function studentReport(): BelongsTo
    {
        return $this->belongsTo(StudentReport::class);
    }
}
