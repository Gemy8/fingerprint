<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DepartmentCostChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'تكلفة الأقسام';

    protected ?string $description = 'أعلى الأقسام من حيث صافي المرتبات في آخر كشف متاح.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 7,
    ];

    protected static ?int $sort = 6;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '340px';

    protected function getData(): array
    {
        $data = app(DashboardInsightsService::class)->departmentCosts($this->pageFilters ?? []);

        return [
            'datasets' => [
                [
                    'label' => 'صافي القسم',
                    'data' => $data['net_totals'],
                    'backgroundColor' => [
                        '#4f46e5',
                        '#14b8a6',
                        '#f59e0b',
                        '#8b5cf6',
                        '#0ea5e9',
                        '#10b981',
                        '#f97316',
                        '#ef4444',
                    ],
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
