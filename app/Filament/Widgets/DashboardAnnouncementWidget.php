<?php

namespace App\Filament\Widgets;

use App\Services\DashboardAnnouncementService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class DashboardAnnouncementWidget extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.dashboard-announcement-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -100;

    public static function canView(): bool
    {
        $user = auth()->user();

        if (! $user || $user->hasRole('super_admin')) {
            return false;
        }

        return app(DashboardAnnouncementService::class)->forUser($user) !== null;
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $companyId = (int) ($this->pageFilters['company_id'] ?? 0);
        $announcement = app(DashboardAnnouncementService::class)->forUser($user, $companyId);

        return [
            'announcement' => $announcement,
            'palette' => $announcement ? app(DashboardAnnouncementService::class)->colorPalette($announcement->color) : null,
            'periodLabel' => $announcement ? app(DashboardAnnouncementService::class)->periodLabel($announcement) : null,
        ];
    }
}
