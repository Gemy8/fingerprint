<?php

namespace App\Filament\Widgets;

use App\Models\Company;
use App\Services\SubscriptionService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class CompanySubscriptionOverviewWidget extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.company-subscription-overview-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && ! $user->hasRole('super_admin') && $user->activeCompanyIds() !== [];
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $companyId = (int) ($this->pageFilters['company_id'] ?? ($user?->activeCompanyIds()[0] ?? 0));
        $company = Company::query()->with('currentSubscription.plan')->find($companyId);

        return [
            'summary' => $company ? app(SubscriptionService::class)->summaryForCompany($company) : [
                'plan_name' => 'بدون خطة',
                'employee_limit' => 0,
                'subscription_end' => '-',
                'price' => 0,
                'discount' => 0,
            ],
        ];
    }
}
