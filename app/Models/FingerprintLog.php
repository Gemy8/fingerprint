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
        'location_id',
        'latitude',
        'longitude',
        'accuracy_m',
        'distance_m',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'punch_time' => 'datetime',
            'raw_data' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_m' => 'float',
            'distance_m' => 'float',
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

    /** الموقع الذي سُجلت منه البصمة (لبصمات بوابة الموظفين). */
    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}

