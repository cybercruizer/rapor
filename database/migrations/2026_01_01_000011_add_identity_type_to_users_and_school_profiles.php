<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('identity_type', 30)->default('NIP')->after('email');
        });

        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->string('principal_id_type', 30)->default('NIP')->after('principal_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('identity_type');
        });

        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->dropColumn('principal_id_type');
        });
    }
};
