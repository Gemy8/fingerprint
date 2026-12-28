<?php

namespace App\Models;

use App\Models\Concerns\DeletesUploadedFiles;
use App\Models\Concerns\ScopesCompaniesByMembership;
use Carbon\Carbon;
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

    /**
     * آخر يوم (شامل) تقدر الشركة تستخدم النظام فيه = تاريخ نهاية الاشتراك نفسه.
     * مفيش أي أيام مهلة: أول ما التاريخ يعدّي نهاية الاشتراك، الشركة بتتوقف فورًا.
     * null = بدون تاريخ انتهاء (مفتوحة).
     */
    public function accessUntil(): ?Carbon
    {
        $end = $this->subscription_end;

        return $end ? Carbon::parse($end)->startOfDay() : null;
    }

    public function isSubscriptionValid(): bool
    {
        $until = $this->accessUntil();

        return $until === null || now('Africa/Cairo')->toDateString() <= $until->toDateString();
    }

    /** Adds "subscription not expired" to a query on the companies table. */
    public static function whereSubscriptionValid($query, string $column = 'companies.subscription_end')
    {
        $today = now('Africa/Cairo')->toDateString();

        return $query->where(function ($q) use ($column, $today): void {
            $q->whereNull($column)->orWhereDate($column, '>=', $today);
        });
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

