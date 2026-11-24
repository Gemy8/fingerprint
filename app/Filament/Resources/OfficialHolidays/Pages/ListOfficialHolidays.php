<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficialHolidays extends ListRecords
{
    protected static string $resource = OfficialHolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
