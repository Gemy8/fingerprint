<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PayrollSetting;
use Carbon\Carbon;

class PayrollSettingsService
{
    public function settings(Company|int $company): PayrollSetting
    {
        return PayrollSetting::forCompany($company);
    }

    public function currentPeriod(Company|int $company, ?Carbon $date = null): array
    {
        $settings = $this->settings($company);
        $date ??= now();

        return match ($settings->pay_period_type) {
            'daily' => [
                'start' => $date->copy()->startOfDay(),
                'end' => $date->copy()->endOfDay(),
            ],
            'weekly' => $this->weeklyPeriod($date, (int) $settings->weekly_lock_day),
            'semi_monthly' => $this->semiMonthlyPeriod($date, (int) $settings->semi_monthly_day),
            default => $this->monthlyPeriod($date, (int) $settings->pay_lock_day),
        };
    }

    private function monthlyPeriod(Carbon $date, int $lockDay): array
    {
        if ($lockDay <= 0) {
            return [
                'start' => $date->copy()->startOfMonth(),
                'end' => $date->copy()->endOfMonth(),
            ];
        }

        $lockDay = min(28, max(1, $lockDay));
        $end = $date->copy()->day <= $lockDay
            ? $date->copy()->day($lockDay)
            : $date->copy()->addMonthNoOverflow()->day($lockDay);

        return [
            'start' => $end->copy()->subMonthNoOverflow()->addDay(),
            'end' => $end,
        ];
    }

    private function semiMonthlyPeriod(Carbon $date, int $splitDay): array
    {
        $splitDay = min(27, max(1, $splitDay));

        if ($date->day <= $splitDay) {
            return [
                'start' => $date->copy()->startOfMonth(),
                'end' => $date->copy()->day($splitDay),
            ];
        }

        return [
            'start' => $date->copy()->day($splitDay)->addDay(),
            'end' => $date->copy()->endOfMonth(),
        ];
    }

    private function weeklyPeriod(Carbon $date, int $weeklyLockDay): array
    {
        $weeklyLockDay = min(6, max(0, $weeklyLockDay));
        $periodStartDay = ($weeklyLockDay + 1) % 7;
        $diff = ($date->dayOfWeek - $periodStartDay + 7) % 7;
        $start = $date->copy()->subDays($diff)->startOfDay();

        return [
            'start' => $start,
            'end' => $start->copy()->addDays(6)->endOfDay(),
        ];
    }
}
