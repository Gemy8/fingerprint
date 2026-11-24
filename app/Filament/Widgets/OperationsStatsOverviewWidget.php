<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $service = app(DashboardInsightsService::class);
        $overview = $service->overview($this->pageFilters ?? []);
        $attendanceTrend = $service->attendanceTrend($this->pageFilters ?? []);
        $netTrend = $service->netPayrollTrend($this->pageFilters ?? []);

        return [
            Stat::make('الموظفون النشطون', number_format($overview['active_employees']))
                ->description('إجمالي الموظفين الفعالين داخل الشركة المحددة')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make('معدل الالتزام', number_format($overview['attendance_rate'], 1) . '%')
                ->description('اعتمادًا على سجلات الحضور خلال الفترة')
                ->descriptionIcon('heroicon-m-bolt')
                ->chart($attendanceTrend['attended'])
                ->color('success'),

            Stat::make('المتأخرون', number_format($overview['late_count']))
                ->description('عدد السجلات التي تحتوي على تأخير')
                ->descriptionIcon('heroicon-m-clock')
                ->chart($attendanceTrend['late'])
                ->color('warning'),

            Stat::make('الغياب', number_format($overview['absent_count']))
                ->description('السجلات المحتسبة غيابًا داخل الفترة')
                ->descriptionIcon('heroicon-m-no-symbol')
                ->chart($attendanceTrend['absent'])
                ->color('danger'),

            Stat::make('صافي كشف المرتبات', number_format($overview['net_payroll'], 2) . ' EGP')
                ->description('آخر كشف محفوظ يطابق الفترة أو أقرب كشف متاح')
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($netTrend['datasets'])
                ->color('info'),

            Stat::make('طلبات تحتاج متابعة', number_format($overview['pending_leaves'] + $overview['pending_over_time_count']))
                ->description('إجازات معلقة + إضافي غير معتمد')
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color('gray'),
        ];
    }
}
