<?php

namespace App\Filament\Resources\Shifts\Pages;

use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\Shifts\ShiftsStyle;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditShift extends EditRecord
{
    protected static string $resource = ShiftResource::class;

    public function boot(): void
    {
        ShiftsStyle::register();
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
}
