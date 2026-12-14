<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Classroom extends Model
{
    protected $fillable = [
        'academic_year_id',
        'major_id',
        'grade_level',
        'name',
        'phase',
        'homeroom_teacher_id',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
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

    /**
     * Ambil daftar kurikulum mapel yang berlaku untuk rombel ini (umum + khusus jurusan rombel).
     */
    public function curriculumSubjects(): Collection
    {
        return GradeLevelSubject::with('subject')
            ->where('academic_year_id', $this->academic_year_id)
            ->where('grade_level', $this->grade_level)
            ->where(function ($query): void {
                $query->whereNull('major_id');
                if ($this->major_id) {
                    $query->orWhere('major_id', $this->major_id);
                }
            })
            ->orderBy('sort_order')
            ->get();
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'classroom_student')
            ->withPivot('academic_year_id')
            ->withTimestamps();
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function studentReports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function studentsForPeriod(?ReportPeriod $period): Collection
    {
        if ($period) {
            $period->loadMissing('academicYear');
        }

        return $this->students()
            ->with(['latestMutation.academicYear', 'latestMutation.reportPeriod'])
            ->orderBy('name')
            ->get()
            ->reject(fn (Student $student) => $student->isMutatedBeforePeriod($period))
            ->values();
    }
}
