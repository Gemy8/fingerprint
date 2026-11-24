<?php

namespace App\Filament\Widgets;

use App\Services\SuperAdminDashboardService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SuperAdminStatsOverviewWidget extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    protected function getStats(): array
    {
        $overview = app(SuperAdminDashboardService::class)->overview();

        return [
            Stat::make('الشركات المشتركة', number_format($overview['subscribed_companies_count']))
                ->description('كل الشركات المرتبطة بخطة اشتراك')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('primary'),

            Stat::make('اشتراكات نشطة', number_format($overview['active_subscriptions_count']))
                ->description('اشتراكات لم تصل إلى تاريخ الانتهاء')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('تنتهي قريبًا', number_format($overview['expiring_soon_count']))
                ->description('الشركات التي ينتهي اشتراكها خلال 7 أيام')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('اشتراكات منتهية', number_format($overview['expired_subscriptions_count']))
                ->description('تحتاج متابعة أو تجديد')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('إجمالي الموظفين', number_format($overview['employees_count']))
                ->description('كل الموظفين داخل الشركات')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('إيراد شهري متوقع', number_format($overview['monthly_revenue'], 2) . ' EGP')
                ->description('حسب سعر الخطط النشطة بعد الخصم')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
