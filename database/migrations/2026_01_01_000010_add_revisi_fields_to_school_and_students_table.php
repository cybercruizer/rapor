<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->string('nss', 50)->nullable()->after('npsn');
            $table->string('phone', 50)->nullable()->after('postal_code');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('family_status', 50)->nullable()->after('religion');
            $table->string('child_order', 10)->nullable()->after('family_status');
            $table->string('phone', 50)->nullable()->after('province');
            $table->string('diploma_year', 10)->nullable()->after('previous_school');
            $table->string('diploma_number', 50)->nullable()->after('diploma_year');
            $table->string('accepted_class', 20)->nullable()->after('diploma_number');
            $table->date('accepted_date')->nullable()->after('accepted_class');
            $table->string('parent_phone', 50)->nullable()->after('parent_province');
            $table->string('guardian_phone', 50)->nullable()->after('guardian_address');
        });
    }

    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->dropColumn(['nss', 'phone']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn([
                'family_status',
                'child_order',
                'phone',
                'diploma_year',
                'diploma_number',
                'accepted_class',
                'accepted_date',
                'parent_phone',
                'guardian_phone',
            ]);
        });
    }
};
