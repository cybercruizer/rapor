<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 20)->unique();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('report_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('semester', 10); // gasal | genap
            $table->string('report_type', 20); // tengah_semester | akhir_semester
            $table->boolean('is_active')->default(false)->index();
            $table->string('report_place')->nullable();
            $table->date('report_date')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'semester', 'report_type'], 'report_periods_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_periods');
        Schema::dropIfExists('academic_years');
    }
};
