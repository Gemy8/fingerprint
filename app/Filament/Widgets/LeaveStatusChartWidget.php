<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class LeaveStatusChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'حالة الإجازات';

    protected ?string $description = 'توزيع طلبات الإجازات والإذن خلال الفترة المختارة.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 4,
    ];

    protected static ?int $sort = 4;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $data = app(DashboardInsightsService::class)->leaveStatuses($this->pageFilters ?? []);

        return [
            'datasets' => [
                [
                    'data' => $data['datasets'],
                    'backgroundColor' => ['#f59e0b', '#10b981', '#ef4444'],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 8,
                    ],
                ],
            ],
            'cutout' => '72%',
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
