<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasRoles;
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */

    protected $fillable = [
        'name',
        'email',
        'password',
        'company_id',
        'role',
        'status',
    ];
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->withPivot(['is_active'])
            ->withTimestamps();
    }

    public function approvedLeaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'approved_by');
    }

    public function activeCompanyIds(): array
    {
        if ($this->hasRole('super_admin')) {
            return Company::query()->pluck('id')->all();
        }

        $companyIds = Company::whereSubscriptionValid($this->companies()
            ->where('companies.status', true)
            ->wherePivot('is_active', true))
            ->pluck('companies.id')
            ->all();

        if ($companyIds === [] && $this->company_id) {
            return Company::whereSubscriptionValid(Company::query()
                ->withoutGlobalScopes()
                ->whereKey($this->company_id)
                ->where('status', true), 'subscription_end')
                ->pluck('id')
                ->all();
        }

        return $companyIds;
    }

    /** True when the user belongs to at least one active company whose subscription has expired. */
    private function hasExpiredCompany(): bool
    {
        $ids = $this->companies()->withoutGlobalScopes()->where('companies.status', true)->wherePivot('is_active', true)->pluck('companies.id')->all();

        if ($ids === [] && $this->company_id) {
            $ids = [$this->company_id];
        }

        return $ids !== [] && Company::query()->withoutGlobalScopes()->whereIn('id', $ids)->get()
            ->contains(fn (Company $company): bool => ! $company->isSubscriptionValid());
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->panelAccessDeniedMessage() === null;
    }

    public function panelAccessDeniedMessage(): ?string
    {
        if (! $this->status) {
            return 'تم إيقاف حسابك، يرجى مراجعة الدعم الفني.';
        }

        if ($this->hasRole('super_admin')) {
            return null;
        }

        if ($this->activeCompanyIds() === []) {
            return $this->hasExpiredCompany()
                ? 'انتهى اشتراك الشركة. يرجى التجديد أو مراجعة الدعم الفني.'
                : 'الشركة غير نشطة أو تم إيقاف عضويتك، يرجى مراجعة الدعم الفني.';
        }

        return null;
    }
    
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }
}
