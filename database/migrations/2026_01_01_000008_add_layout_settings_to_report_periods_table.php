<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_periods', function (Blueprint $table): void {
            $table->unsignedSmallInteger('margin_top')->default(14)->after('report_date');
            $table->unsignedSmallInteger('margin_right')->default(16)->after('margin_top');
            $table->unsignedSmallInteger('margin_bottom')->default(20)->after('margin_right');
            $table->unsignedSmallInteger('margin_left')->default(16)->after('margin_bottom');
            $table->json('layout_breaks')->nullable()->after('margin_left');
        });
    }

    public function down(): void
    {
        Schema::table('report_periods', function (Blueprint $table): void {
            $table->dropColumn([
                'margin_top',
                'margin_right',
                'margin_bottom',
                'margin_left',
                'layout_breaks',
            ]);
        });
    }
};
