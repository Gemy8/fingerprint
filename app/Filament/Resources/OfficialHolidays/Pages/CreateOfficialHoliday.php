<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOfficialHoliday extends CreateRecord
{
    protected static string $resource = OfficialHolidayResource::class;

    protected function afterCreate(): void
    {
        $this->record->syncRelatedRecords();
    }
}
