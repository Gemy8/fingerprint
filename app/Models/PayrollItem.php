<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'base_salary',
        'bonus',
        'paid_bonus_total',
        'overtime_pay',
        'delay_deduction',
        'early_leave_deduction',
        'absence_deduction',
        'insurance_deduction',
        'admin_deduction',
        'cl_deduction',
        'loan_deduction',
        'absence_days',
        'delay_minutes',
        'early_leave_minutes',
        'overtime_hours',
        'net_salary',
    ];

    public function payrollRun()
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
