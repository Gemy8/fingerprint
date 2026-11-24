<?php

namespace App\Filament\Widgets;

use App\Services\SuperAdminDashboardService;
use Filament\Widgets\ChartWidget;

class SuperAdminSubscriptionExpiryChartWidget extends ChartWidget
{
    protected ?string $heading = 'حالة انتهاء الاشتراكات';

    protected ?string $description = 'تجميع سريع للشركات حسب قرب تاريخ انتهاء الاشتراك.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 7,
    ];

    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    protected function getData(): array
    {
        $buckets = app(SuperAdminDashboardService::class)->expiryBuckets();

        return [
            'datasets' => [
                [
                    'label' => 'عدد الشركات',
                    'data' => $buckets['data'],
                    'backgroundColor' => ['#ef4444', '#f59e0b', '#3b82f6', '#22c55e', '#94a3b8'],
                    'borderRadius' => 8,
                ],
            ],
            'labels' => $buckets['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
