<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('majors', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->foreignId('major_id')->nullable()->after('academic_year_id')->constrained('majors')->nullOnDelete();
        });

        Schema::table('grade_level_subjects', function (Blueprint $table): void {
            $table->dropUnique('grade_level_subjects_unique');
            $table->foreignId('major_id')->nullable()->after('grade_level')->constrained('majors')->nullOnDelete();
            $table->boolean('is_elective')->default(false)->after('subject_id');
            $table->string('custom_name')->nullable()->after('is_elective');

            $table->unique(
                ['academic_year_id', 'grade_level', 'major_id', 'subject_id'],
                'grade_level_subjects_year_level_major_subject_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('grade_level_subjects', function (Blueprint $table): void {
            $table->dropUnique('grade_level_subjects_year_level_major_subject_unique');
            $table->dropConstrainedForeignId('major_id');
            $table->dropColumn(['is_elective', 'custom_name']);
            $table->unique(['academic_year_id', 'grade_level', 'subject_id'], 'grade_level_subjects_unique');
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('major_id');
        });

        Schema::dropIfExists('majors');
    }
};
