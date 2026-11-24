<?php

namespace App\Models;

use App\Models\Concerns\DeletesUploadedFiles;
use App\Models\Concerns\ScopesCompaniesByMembership;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use DeletesUploadedFiles;
    use ScopesCompaniesByMembership;

    protected array $uploadedFileAttributes = [
        'logo',
    ];

    protected $fillable = [
        'name',
        'slug',
        'phone',
        'email',
        'logo',
        'address',
        'notes',
        'employee_limit',
        'subscription_end',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'subscription_end' => 'date',
            'status' => 'boolean',
        ];
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot(['is_active'])
            ->withTimestamps();
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class);
    }

    public function officialHolidays()
    {
        return $this->hasMany(OfficialHoliday::class);
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function payrollRuns()
    {
        return $this->hasMany(PayrollRun::class);
    }

    public function payrollSetting()
    {
        return $this->hasOne(PayrollSetting::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function currentSubscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany('end_date');
    }
}
