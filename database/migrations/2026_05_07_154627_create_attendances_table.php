<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {

            $table->id();

            $table->foreignId('employee_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('shift_id')
                ->nullable()
                ->nullOnDelete()
                ->constrained();

            $table->foreignId('device_id')
                ->nullable()
                ->nullOnDelete()
                ->constrained();

            $table->date('work_date');

            $table->dateTime('check_in_time')
                ->nullable();

            $table->dateTime('check_out_time')
                ->nullable();

            $table->decimal('total_hours', 5, 2)
                ->nullable();

            $table->integer('late_minutes')
                ->default(0);

            $table->integer('overtime_minutes')
                ->default(0);

            $table->integer('early_leave_minutes')
                ->default(0);

            $table->foreignId('overtime_approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('overtime_approved_at')
                ->nullable();

            $table->boolean('is_overnight')
                ->default(false);

            $table->enum('status', [
                'present',
                'absent',
                'late',
                'missing_check_in',
                'missing_check_out',
                'wrong_shift',
                'early_leave',
                'holiday',
                'off_day',
                'overtime',
                'leave',
                'rejected_leave',
            ])->default('present');

            $table->enum('source', [
                'device',
                'manual',
                'api'
            ])->default('device');

            $table->enum('attendance_type', [
                'normal',
                'mission',
                'remote',
                'field',
            ])->default('normal');

            $table->text('notes')
                ->nullable();

            $table->timestamps();

            $table->unique(['employee_id', 'work_date']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
