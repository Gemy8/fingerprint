<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Locations\LocationsStyle;
use App\Filament\Resources\Locations\Schemas\LocationForm;
use App\Services\LocationAssignmentService;
use Filament\Resources\Pages\CreateRecord;

class CreateLocation extends CreateRecord
{
    protected static string $resource = LocationResource::class;

    /** @var array<int, int> */
    protected array $pendingEmployeeIds = [];

    public function boot(): void
    {
        LocationsStyle::register();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = LocationForm::applyMapLink($data);

        $this->pendingEmployeeIds = array_map('intval', (array) ($data['employee_ids'] ?? []));

        unset($data['employee_ids']);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(LocationAssignmentService::class)->sync($this->record, $this->pendingEmployeeIds);
    }

    protected function getRedirectUrl(): string
    {
        return LocationResource::getUrl('index');
    }
}
