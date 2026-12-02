<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('majors')) {
            Schema::create('majors', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('classrooms', 'major_id')) {
            Schema::table('classrooms', function (Blueprint $table): void {
                $table->foreignId('major_id')->nullable()->after('academic_year_id')->constrained('majors')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('grade_level_subjects', 'major_id')) {
            Schema::table('grade_level_subjects', function (Blueprint $table): void {
                $table->foreignId('major_id')->nullable()->after('grade_level')->constrained('majors')->nullOnDelete();
                $table->boolean('is_elective')->default(false)->after('subject_id');
                $table->string('custom_name')->nullable()->after('is_elective');

                // Create the replacement unique index (starting with academic_year_id) before
                // dropping the old one so MySQL keeps a supporting index for the foreign key.
                $table->unique(
                    ['academic_year_id', 'grade_level', 'major_id', 'subject_id'],
                    'grade_level_subjects_year_level_major_subject_unique'
                );
            });
        }

        if (Schema::hasIndex('grade_level_subjects', 'grade_level_subjects_unique')) {
            Schema::table('grade_level_subjects', function (Blueprint $table): void {
                $table->dropUnique('grade_level_subjects_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('grade_level_subjects', 'grade_level_subjects_unique')) {
            Schema::table('grade_level_subjects', function (Blueprint $table): void {
                $table->unique(['academic_year_id', 'grade_level', 'subject_id'], 'grade_level_subjects_unique');
            });
        }

        Schema::table('grade_level_subjects', function (Blueprint $table): void {
            $table->dropUnique('grade_level_subjects_year_level_major_subject_unique');
            $table->dropConstrainedForeignId('major_id');
            $table->dropColumn(['is_elective', 'custom_name']);
        });

        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('major_id');
        });

        Schema::dropIfExists('majors');
    }
};
