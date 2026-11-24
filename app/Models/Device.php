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
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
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
