<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Filament\Resources\OfficialHolidays\OfficialHolidaysStyle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficialHolidays extends ListRecords
{
    protected static string $resource = OfficialHolidayResource::class;

    public function boot(): void
    {
        OfficialHolidaysStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
