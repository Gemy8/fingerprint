<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('ot_rounding')->default('exact');
            $table->unsignedInteger('ot_grace_after_shift')->default(15);
            $table->string('delay_policy')->default('exact');
            $table->decimal('delay_multiplier', 8, 2)->default(1);
            $table->unsignedInteger('work_days_per_month')->default(26);
            $table->string('pay_period_type')->default('monthly');
            $table->boolean('auto_detect_shift')->default(false);
            $table->unsignedInteger('auto_detect_tolerance')->default(60);
            $table->unsignedInteger('pre_shift_punch_window_minutes')->default(60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_settings');
    }
};
