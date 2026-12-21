<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class PendingLocationPunch extends Model
{
    use ScopesByCompanyMembership;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'company_id',
        'employee_id',
        'location_id',
        'punch_time',
        'type',
        'latitude',
        'longitude',
        'accuracy_m',
        'distance_m',
        'flag_reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'fingerprint_log_id',
    ];

    protected function casts(): array
    {
        return [
            'punch_time' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_m' => 'float',
            'distance_m' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function fingerprintLog()
    {
        return $this->belongsTo(FingerprintLog::class);
    }

    public function directionLabel(): string
    {
        return $this->type === 'out' ? 'انصراف' : 'حضور';
    }
}
