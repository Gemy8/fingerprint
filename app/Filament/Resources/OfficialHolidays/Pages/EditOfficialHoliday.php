<?php

namespace App\Filament\Resources\OfficialHolidays\Pages;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Filament\Resources\OfficialHolidays\OfficialHolidaysStyle;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditOfficialHoliday extends EditRecord
{
    protected static string $resource = OfficialHolidayResource::class;

    public function boot(): void
    {
        OfficialHolidaysStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->extraAttributes(['class' => 'rb-soft']),
            DeleteAction::make()->extraAttributes(['class' => 'rb-danger']),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }

    protected function afterSave(): void
    {
        $this->record->syncRelatedRecords();
    }
}
