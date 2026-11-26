<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'device_type',
        'serial_number',
        'ip_address',
        'port',
        'location',
        'model',
        'status',
        'last_synced_at',
        'last_sync_status',
        'last_sync_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
