<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class PayrollSetting extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'ot_rounding',
        'ot_grace_after_shift',
        'delay_policy',
        'delay_multiplier',
        'early_leave_enabled',
        'early_leave_grace_minutes',
        'early_leave_multiplier',
        'work_days_per_month',
        'auto_detect_shift',
        'auto_detect_tolerance',
        'pre_shift_punch_window_minutes',
    ];

    protected function casts(): array
    {
        return [
            'delay_multiplier' => 'decimal:2',
            'early_leave_enabled' => 'boolean',
            'early_leave_grace_minutes' => 'integer',
            'early_leave_multiplier' => 'decimal:2',
            'auto_detect_shift' => 'boolean',
            'pre_shift_punch_window_minutes' => 'integer',
        ];
    }

    public static function defaults(): array
    {
        return [
            'ot_rounding' => 'exact',
            'ot_grace_after_shift' => 15,
            'delay_policy' => 'exact',
            'delay_multiplier' => 1,
            'early_leave_enabled' => true,
            'early_leave_grace_minutes' => 0,
            'early_leave_multiplier' => 1,
            'work_days_per_month' => 26,
            'auto_detect_shift' => false,
            'auto_detect_tolerance' => 60,
            'pre_shift_punch_window_minutes' => 60,
        ];
    }

    public static function forCompany(Company|int $company): self
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        return self::firstOrCreate(
            ['company_id' => $companyId],
            self::defaults(),
        );
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
