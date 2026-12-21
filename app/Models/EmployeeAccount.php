<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class EmployeeAccount extends Authenticatable
{
    use Notifiable;
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'employee_id',
        'username',
        'password',
        'must_change_password',
        'is_active',
        'last_login_at',
        'device_token_hash',
        'device_bound_at',
        'pending_device_token_hash',
        'device_requested_at',
        'failed_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'device_token_hash',
        'pending_device_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'device_bound_at' => 'datetime',
            'device_requested_at' => 'datetime',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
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

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isDeviceBound(): bool
    {
        return filled($this->device_token_hash);
    }

    public function hasPendingDevice(): bool
    {
        return filled($this->pending_device_token_hash);
    }

    public function deviceStateLabel(): string
    {
        if ($this->hasPendingDevice()) {
            return 'جهاز بانتظار الاعتماد';
        }

        if ($this->isDeviceBound()) {
            return 'جهاز معتمد';
        }

        return 'لم يُربط بجهاز';
    }

    public function deviceStateColor(): string
    {
        if ($this->hasPendingDevice()) {
            return 'warning';
        }

        if ($this->isDeviceBound()) {
            return 'success';
        }

        return 'gray';
    }
}
