<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class PayrollAdjustment extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'employee_id',
        'type',
        'amount',
        'effective_from',
        'effective_to',
        'is_active',
        'is_paid_bonus',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
            'is_paid_bonus' => 'boolean',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PayrollAdjustment $adjustment): void {
            if ($adjustment->type !== 'monthly_bonus') {
                $adjustment->is_paid_bonus = false;
            }
        });
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
