<?php

namespace App\Filament\Resources\DashboardAnnouncements\Pages;

use App\Filament\Resources\DashboardAnnouncements\DashboardAnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDashboardAnnouncement extends CreateRecord
{
    protected static string $resource = DashboardAnnouncementResource::class;
}
