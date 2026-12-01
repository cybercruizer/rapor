<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_extracurriculars', function (Blueprint $table): void {
            $table->string('score', 30)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('student_extracurriculars', function (Blueprint $table): void {
            $table->dropColumn('score');
        });
    }
};
