<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class EmployeeLoan extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'employee_id',
        'amount',
        'installment_months',
        'monthly_installment',
        'start_date',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'monthly_installment' => 'decimal:2',
            'start_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function deductions()
    {
        return $this->hasMany(LoanDeduction::class);
    }
}
