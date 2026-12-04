<?php

namespace App\Filament\Resources\Shifts\Pages;

use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\Shifts\ShiftsStyle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShifts extends ListRecords
{
    protected static string $resource = ShiftResource::class;

    public function boot(): void
    {
        ShiftsStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
