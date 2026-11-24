<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_shift_schedules', function (Blueprint $table): void {
            $table->date('start_date')->nullable()->after('days');
            $table->date('end_date')->nullable()->after('start_date');
            $table->index(['employee_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::table('employee_shift_schedules', function (Blueprint $table): void {
            $table->dropIndex(['employee_id', 'start_date', 'end_date']);
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
