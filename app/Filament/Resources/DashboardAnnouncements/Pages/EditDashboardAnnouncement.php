<?php

namespace App\Filament\Resources\DashboardAnnouncements\Pages;

use App\Filament\Resources\DashboardAnnouncements\DashboardAnnouncementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDashboardAnnouncement extends EditRecord
{
    protected static string $resource = DashboardAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
