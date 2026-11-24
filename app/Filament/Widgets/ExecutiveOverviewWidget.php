<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class ExecutiveOverviewWidget extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.executive-overview-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getViewData(): array
    {
        $service = app(DashboardInsightsService::class);
        $overview = $service->overview($this->pageFilters ?? []);

        return [
            'overview' => $overview,
            'companyName' => $service->companyName($this->pageFilters ?? []),
            'periodLabel' => $service->periodLabel($this->pageFilters ?? []),
        ];
    }
}
