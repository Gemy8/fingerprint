<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class PayrollCompositionChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'مكونات كشف المرتبات';

    protected ?string $description = 'قراءة سريعة لحجم الأساسي والمكافآت والإضافي مقابل الخصومات.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 5,
    ];

    protected static ?int $sort = 5;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '340px';

    protected function getData(): array
    {
        $data = app(DashboardInsightsService::class)->payrollComposition($this->pageFilters ?? []);

        return [
            'datasets' => [
                [
                    'data' => $data['datasets'],
                    'backgroundColor' => ['#4f46e5', '#22c55e', '#06b6d4', '#ef4444'],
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
        ];
    }

    protected function getType(): string
    {
        return 'polarArea';
    }
}
