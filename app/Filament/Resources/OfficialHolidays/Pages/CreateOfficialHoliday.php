<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Filament\Resources\OfficialHolidays\OfficialHolidaysStyle;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateOfficialHoliday extends CreateRecord
{
    protected static string $resource = OfficialHolidayResource::class;

    public function boot(): void
    {
        OfficialHolidaysStyle::register();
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

    protected function afterCreate(): void
    {
        $this->record->syncRelatedRecords();
    }
}
