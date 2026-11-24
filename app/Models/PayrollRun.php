<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'period',
        'period_start',
        'period_end',
        'status',
        'gross_total',
        'deductions_total',
        'net_total',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }
}
