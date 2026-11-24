<?php

namespace App\Services;

use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SuperAdminDashboardService
{
    public function overview(): array
    {
        $today = now('Africa/Cairo')->startOfDay();
        $soon = $today->copy()->addDays(7);

        $companies = Company::query()
            ->withoutGlobalScopes()
            ->with(['currentSubscription.plan'])
            ->withCount(['employees', 'users'])
            ->get();

        $subscribed = $companies->filter(fn (Company $company): bool => (bool) $company->currentSubscription);
        $activeSubscriptions = $subscribed->filter(
            fn (Company $company): bool => $company->currentSubscription?->end_date
                && $company->currentSubscription->end_date->greaterThanOrEqualTo($today)
        );
        $expiredSubscriptions = $subscribed->filter(
            fn (Company $company): bool => $company->currentSubscription?->end_date
                && $company->currentSubscription->end_date->lessThan($today)
        );
        $expiringSoon = $activeSubscriptions->filter(
            fn (Company $company): bool => $company->currentSubscription?->end_date
                && $company->currentSubscription->end_date->betweenIncluded($today, $soon)
        );
        $nearestExpiring = $activeSubscriptions
            ->sortBy(fn (Company $company): string => $company->currentSubscription?->end_date?->toDateString() ?? '9999-12-31')
            ->first();

        $monthlyRevenue = $activeSubscriptions->sum(function (Company $company): float {
            $plan = $company->currentSubscription?->plan;

            return max(0, (float) ($plan?->price ?? 0) - (float) ($plan?->discount ?? 0));
        });

        return [
            'companies_count' => $companies->count(),
            'active_companies_count' => $companies->where('status', true)->count(),
            'subscribed_companies_count' => $subscribed->count(),
            'active_subscriptions_count' => $activeSubscriptions->count(),
            'expired_subscriptions_count' => $expiredSubscriptions->count(),
            'expiring_soon_count' => $expiringSoon->count(),
            'employees_count' => $companies->sum('employees_count'),
            'users_count' => $companies->sum('users_count'),
            'monthly_revenue' => $monthlyRevenue,
            'nearest_expiring' => $nearestExpiring ? $this->companySummary($nearestExpiring, $today) : null,
        ];
    }

    public function companiesQuery(): Builder
    {
        return Company::query()
            ->withoutGlobalScopes()
            ->with(['currentSubscription.plan'])
            ->withCount('employees')
            ->latest('id');
    }

    public function planDistribution(): array
    {
        $rows = Company::query()
            ->withoutGlobalScopes()
            ->with('currentSubscription.plan')
            ->get()
            ->groupBy(fn (Company $company): string => $company->currentSubscription?->plan?->name ?: 'بدون خطة')
            ->map(fn (Collection $companies): int => $companies->count())
            ->sortDesc();

        return [
            'labels' => $rows->keys()->values()->all(),
            'data' => $rows->values()->all(),
        ];
    }

    public function expiryBuckets(): array
    {
        $today = now('Africa/Cairo')->startOfDay();

        $buckets = [
            'منتهية' => 0,
            'خلال 7 أيام' => 0,
            'خلال 30 يوم' => 0,
            'أكثر من 30 يوم' => 0,
            'بدون تاريخ' => 0,
        ];

        Company::query()
            ->withoutGlobalScopes()
            ->with('currentSubscription')
            ->get()
            ->each(function (Company $company) use (&$buckets, $today): void {
                $endDate = $company->currentSubscription?->end_date ?? $company->subscription_end;

                if (! $endDate) {
                    $buckets['بدون تاريخ']++;

                    return;
                }

                $date = Carbon::parse($endDate)->startOfDay();
                $days = $today->diffInDays($date, false);

                if ($days < 0) {
                    $buckets['منتهية']++;
                } elseif ($days <= 7) {
                    $buckets['خلال 7 أيام']++;
                } elseif ($days <= 30) {
                    $buckets['خلال 30 يوم']++;
                } else {
                    $buckets['أكثر من 30 يوم']++;
                }
            });

        return [
            'labels' => array_keys($buckets),
            'data' => array_values($buckets),
        ];
    }

    public function companySummary(Company $company, ?Carbon $today = null): array
    {
        $today ??= now('Africa/Cairo')->startOfDay();
        $subscription = $company->currentSubscription;
        $plan = $subscription?->plan;
        $endDate = $subscription?->end_date ?? $company->subscription_end;
        $daysLeft = $endDate ? $today->diffInDays(Carbon::parse($endDate)->startOfDay(), false) : null;
        $limit = (int) ($plan?->employee_limit ?? $company->employee_limit ?? 0);
        $employeesCount = (int) ($company->employees_count ?? $company->employees()->count());

        return [
            'id' => $company->id,
            'name' => $company->name,
            'plan_name' => $plan?->name ?? 'بدون خطة',
            'price' => max(0, (float) ($plan?->price ?? 0) - (float) ($plan?->discount ?? 0)),
            'employee_limit' => $limit,
            'employees_count' => $employeesCount,
            'usage_percent' => $limit > 0 ? min(100, round(($employeesCount / $limit) * 100, 1)) : 0,
            'subscription_end' => $endDate ? Carbon::parse($endDate)->format('Y-m-d') : '-',
            'days_left' => $daysLeft,
            'status' => (bool) $company->status,
        ];
    }
}
