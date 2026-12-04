<?php

namespace App\Filament\Resources\DashboardAnnouncements\Pages;

use App\Filament\Resources\DashboardAnnouncements\AnnouncementsStyle;
use App\Filament\Resources\DashboardAnnouncements\DashboardAnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDashboardAnnouncements extends ListRecords
{
    protected static string $resource = DashboardAnnouncementResource::class;

    public function mount(): void
    {
        AnnouncementsStyle::register();
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
