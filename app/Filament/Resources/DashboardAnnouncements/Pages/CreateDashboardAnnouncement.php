<?php

namespace App\Filament\Resources\DashboardAnnouncements\Pages;

use App\Filament\Resources\DashboardAnnouncements\AnnouncementsStyle;
use App\Filament\Resources\DashboardAnnouncements\DashboardAnnouncementResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateDashboardAnnouncement extends CreateRecord
{
    protected static string $resource = DashboardAnnouncementResource::class;

    public function mount(): void
    {
        AnnouncementsStyle::register();
        parent::mount();
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->extraAttributes(['class' => 'rb-soft']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }
}
