<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('report_period_id')->constrained('report_periods')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->text('competency_description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['report_period_id', 'classroom_id', 'subject_id', 'student_id'],
                'grades_period_class_subject_student_unique'
            );
        });

        Schema::create('student_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('report_period_id')->constrained('report_periods')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('cocurricular_notes')->nullable();
            $table->unsignedInteger('sick_days')->default(0);
            $table->unsignedInteger('permission_days')->default(0);
            $table->unsignedInteger('absent_days')->default(0);
            $table->text('homeroom_notes')->nullable();
            $table->string('promotion_status', 30)->nullable(); // naik_kelas | tidak_naik_kelas | lulus | tidak_lulus
            $table->string('promotion_note')->nullable();
            $table->timestamps();

            $table->unique(['report_period_id', 'student_id'], 'student_reports_period_student_unique');
        });

        Schema::create('student_extracurriculars', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_report_id')->constrained('student_reports')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_extracurriculars');
        Schema::dropIfExists('student_reports');
        Schema::dropIfExists('grades');
    }
};
