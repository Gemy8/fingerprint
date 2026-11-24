<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanDeduction extends Model
{
    protected $fillable = [
        'employee_loan_id',
        'payroll_run_id',
        'amount',
        'installment_number',
    ];

    public function loan()
    {
        return $this->belongsTo(EmployeeLoan::class, 'employee_loan_id');
    }

    public function payrollRun()
    {
        return $this->belongsTo(PayrollRun::class);
    }
}

