<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function syncCompanyPlan(Company $company, ?int $planId, ?string $subscriptionEnd): void
    {
        if (! $planId) {
            return;
        }

        $plan = Plan::query()->findOrFail($planId);
        $endDate = Carbon::parse($subscriptionEnd ?: now('Africa/Cairo')->toDateString())->toDateString();
        $currentSubscription = $company->currentSubscription;

        if ($currentSubscription && (int) $currentSubscription->plan_id === (int) $plan->id) {
            $currentSubscription->update([
                'end_date' => $endDate,
            ]);
        } else {
            Subscription::query()->create([
                'company_id' => $company->id,
                'plan_id' => $plan->id,
                'start_date' => now('Africa/Cairo')->toDateString(),
                'end_date' => $endDate,
                'payment_status' => 'pending',
            ]);
        }

        $company->updateQuietly([
            'employee_limit' => (int) $plan->employee_limit,
            'subscription_end' => $endDate,
        ]);
    }

    public function employeeLimit(Company $company): int
    {
        return max(
            0,
            (int) ($company->currentSubscription?->plan?->employee_limit ?? $company->employee_limit ?? 0),
        );
    }

    public function ensureCanAddEmployee(Company $company, int $increment = 1): void
    {
        $limit = $this->employeeLimit($company);

        if ($limit <= 0) {
            throw ValidationException::withMessages([
                'company_id' => 'لا توجد خطة نشطة أو حد موظفين صالح لهذه الشركة.',
            ]);
        }

        $currentEmployeesCount = $company->employees()->count();

        if (($currentEmployeesCount + $increment) > $limit) {
            throw ValidationException::withMessages([
                'company_id' => 'تم الوصول إلى الحد الأقصى للموظفين في الخطة الحالية (' . $limit . ').',
            ]);
        }
    }

    public function ensureWithinEmployeeLimitForAttendance(Company $company): void
    {
        $limit = $this->employeeLimit($company);

        if ($limit <= 0) {
            throw ValidationException::withMessages([
                'company_id' => 'لا توجد خطة نشطة أو حد موظفين صالح لهذه الشركة.',
            ]);
        }

        $employeesCount = $company->employees()->count();

        if ($employeesCount > $limit) {
            throw ValidationException::withMessages([
                'company_id' => 'عدد الموظفين الحالي (' . $employeesCount . ') أكبر من الحد المسموح به في الخطة (' . $limit . ').',
            ]);
        }
    }

    public function summaryForCompany(Company $company): array
    {
        $subscription = $company->currentSubscription;
        $plan = $subscription?->plan;

        return [
            'plan_name' => $plan?->name ?? 'بدون خطة',
            'employee_limit' => $plan?->employee_limit ?? $company->employee_limit ?? 0,
            'subscription_end' => $subscription?->end_date?->format('Y-m-d') ?? $company->subscription_end?->format('Y-m-d') ?? '-',
            'price' => (float) ($plan?->price ?? 0),
            'discount' => (float) ($plan?->discount ?? 0),
        ];
    }
}
