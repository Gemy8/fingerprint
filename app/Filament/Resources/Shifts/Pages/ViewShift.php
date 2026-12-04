<?php

namespace App\Filament\Resources\Shifts\Pages;

use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\Shifts\ShiftsStyle;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewShift extends ViewRecord
{
    protected static string $resource = ShiftResource::class;

    public function boot(): void
    {
        ShiftsStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
