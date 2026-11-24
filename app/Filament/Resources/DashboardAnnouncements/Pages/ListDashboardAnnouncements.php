<?php

namespace App\Filament\Resources\DashboardAnnouncements\Pages;

use App\Filament\Resources\DashboardAnnouncements\DashboardAnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDashboardAnnouncements extends ListRecords
{
    protected static string $resource = DashboardAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
