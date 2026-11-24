<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\Concerns\HandlesShiftAssignments;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Company;
use App\Services\SubscriptionService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateEmployee extends CreateRecord
{
    use HandlesShiftAssignments;

    protected static string $resource = EmployeeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->storeAdditionalShiftIds($data);
    }

    protected function beforeCreate(): void
    {
        $company = Company::query()->findOrFail((int) ($this->data['company_id'] ?? 0));

        try {
            app(SubscriptionService::class)->ensureCanAddEmployee($company);
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('لقد تجاوزت حد الخطة')
                ->body(collect($exception->errors())->flatten()->first() ?: 'لا يمكن إضافة موظف جديد لأن الشركة تجاوزت الحد المسموح به في الخطة الحالية.')
                ->danger()
                ->send();

            $this->halt();
        }
    }

    protected function afterCreate(): void
    {
        $this->syncAdditionalShifts($this->record);
    }
}
