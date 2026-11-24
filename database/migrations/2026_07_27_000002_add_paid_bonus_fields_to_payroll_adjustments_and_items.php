<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_adjustments', function (Blueprint $table): void {
            $table->boolean('is_paid_bonus')->default(false)->after('type');
        });

        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->decimal('paid_bonus_total', 12, 2)->default(0)->after('bonus');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->dropColumn('paid_bonus_total');
        });

        Schema::table('payroll_adjustments', function (Blueprint $table): void {
            $table->dropColumn('is_paid_bonus');
        });
    }
};
