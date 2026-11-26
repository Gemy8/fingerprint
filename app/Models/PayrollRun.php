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
        'approved_by',
        'approved_at',
        'paid_by',
        'paid_at',
        'reopened_by',
        'reopened_at',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';

    /** Statuses whose loan installments count as really deducted. */
    public const COMMITTED_STATUSES = [self::STATUS_APPROVED, self::STATUS_PAID];

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_APPROVED => 'معتمد',
            self::STATUS_PAID => 'تم الصرف',
            default => 'مسودة',
        };
    }

    public function isLocked(): bool
    {
        return $this->status !== self::STATUS_DRAFT;
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'reopened_at' => 'datetime',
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
