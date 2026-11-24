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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_code');
            $table->string('biometric_code')->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->date('hire_date')->nullable();
            $table->decimal('salary', 10, 2)->nullable();
            $table->decimal('overtime_hour_rate', 12, 2)->default(0);
            $table->decimal('monthly_bonus', 12, 2)->default(0);
            $table->decimal('insurance_deduction', 12, 2)->default(0);
            $table->decimal('admin_deduction', 12, 2)->default(0);
            $table->decimal('cl_deduction', 12, 2)->default(0);
            $table->decimal('loan_balance', 12, 2)->default(0);
            $table->decimal('loan_installment', 12, 2)->default(0);
            $table->unsignedInteger('annual_leave_days')->default(21);
            $table->unsignedInteger('casual_leave_days')->default(7);
            $table->unsignedInteger('sick_leave_days')->default(30);
            $table->string('photo')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'employee_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
