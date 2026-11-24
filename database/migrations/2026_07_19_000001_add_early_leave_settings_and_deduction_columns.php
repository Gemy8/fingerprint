<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_settings', function (Blueprint $table): void {
            $table->boolean('early_leave_enabled')->default(true)->after('delay_multiplier');
            $table->unsignedInteger('early_leave_grace_minutes')->default(0)->after('early_leave_enabled');
            $table->decimal('early_leave_multiplier', 8, 2)->default(1)->after('early_leave_grace_minutes');
        });

        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->decimal('early_leave_deduction', 12, 2)->default(0)->after('delay_deduction');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->dropColumn('early_leave_deduction');
        });

        Schema::table('payroll_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'early_leave_enabled',
                'early_leave_grace_minutes',
                'early_leave_multiplier',
            ]);
        });
    }
};
