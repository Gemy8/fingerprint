<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class FingerprintLog extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'user_id',
        'punch_code',
        'device_id',
        'company_id',
        'punch_time',
        'type',
        'source',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'punch_time' => 'datetime',
            'raw_data' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
