<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class AttendanceTrendChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'اتجاه الحضور خلال الفترة';

    protected ?string $description = 'يعرض الحضور الفعلي والتأخير والغياب يومًا بيوم.';

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 8,
    ];

    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $trend = app(DashboardInsightsService::class)->attendanceTrend($this->pageFilters ?? []);

        return [
            'datasets' => [
                [
                    'label' => 'حضور',
                    'data' => $trend['attended'],
                    'borderColor' => '#4f46e5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'تأخير',
                    'data' => $trend['late'],
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'غياب',
                    'data' => $trend['absent'],
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $trend['labels'],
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
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
