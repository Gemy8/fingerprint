<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Locations\LocationsStyle;
use App\Filament\Resources\Locations\Schemas\LocationForm;
use App\Services\LocationAssignmentService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLocation extends EditRecord
{
    protected static string $resource = LocationResource::class;

    /** @var array<int, int> */
    protected array $pendingEmployeeIds = [];

    protected bool $employeeIdsSubmitted = false;

    public function boot(): void
    {
        LocationsStyle::register();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['employee_ids'] = app(LocationAssignmentService::class)->assignedEmployeeIds($this->record);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = LocationForm::applyMapLink($data);

        $this->employeeIdsSubmitted = array_key_exists('employee_ids', $data);
        $this->pendingEmployeeIds = array_map('intval', (array) ($data['employee_ids'] ?? []));

        unset($data['employee_ids']);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->employeeIdsSubmitted) {
            app(LocationAssignmentService::class)->sync($this->record, $this->pendingEmployeeIds);
        }
    }

    protected function getRedirectUrl(): string
    {
        return LocationResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('حذف')
                ->extraAttributes(['class' => 'rb-danger']),
        ];
    }
}
