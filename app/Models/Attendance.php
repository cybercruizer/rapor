<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const STATUS_SICK = 'S';

    public const STATUS_PERMISSION = 'I';

    public const STATUS_ALPHA = 'A';

    public const STATUS_LABELS = [
        self::STATUS_SICK => 'Sakit',
        self::STATUS_PERMISSION => 'Ijin',
        self::STATUS_ALPHA => 'Alpha',
    ];

    protected $fillable = [
        'classroom_id',
        'student_id',
        'date',
        'status',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
