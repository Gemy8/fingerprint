<?php

namespace App\Filament\Widgets;

use App\Services\SuperAdminDashboardService;
use Filament\Widgets\ChartWidget;

class SuperAdminPlanDistributionChartWidget extends ChartWidget
{
    protected ?string $heading = 'توزيع الشركات على الخطط';

    protected ?string $description = 'يوضح حجم كل خطة من إجمالي الشركات الحالية.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 5,
    ];

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    protected function getData(): array
    {
        $distribution = app(SuperAdminDashboardService::class)->planDistribution();

        return [
            'datasets' => [
                [
                    'data' => $distribution['data'],
                    'backgroundColor' => ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2'],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $distribution['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
