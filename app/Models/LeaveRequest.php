<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class LeaveRequest extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'employee_id',
        'requested_by',
        'approved_by',
        'leave_type',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'days_count',
        'minutes_count',
        'is_paid',
        'status',
        'reason',
        'review_note',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_paid' => 'boolean',
            'approved_at' => 'datetime',
            'days_count' => 'decimal:2',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function coveredDates(): Collection
    {
        return collect(CarbonPeriod::create($this->start_date, $this->end_date))
            ->map(fn (Carbon $date): string => $date->toDateString());
    }
}
