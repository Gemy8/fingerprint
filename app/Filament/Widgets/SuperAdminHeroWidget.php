<?php

namespace App\Filament\Widgets;

use App\Services\SuperAdminDashboardService;
use Filament\Widgets\Widget;

class SuperAdminHeroWidget extends Widget
{
    protected string $view = 'filament.widgets.super-admin-hero-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'overview' => app(SuperAdminDashboardService::class)->overview(),
        ];
    }
}
