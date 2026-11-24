<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditOfficialHoliday extends EditRecord
{
    protected static string $resource = OfficialHolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->syncRelatedRecords();
    }
}
