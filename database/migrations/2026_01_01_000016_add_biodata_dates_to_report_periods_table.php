<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_periods', function (Blueprint $table) {
            $table->json('biodata_dates')->nullable()->after('report_date');
        });
    }

    public function down(): void
    {
        Schema::table('report_periods', function (Blueprint $table) {
            $table->dropColumn('biodata_dates');
        });
    }
};
