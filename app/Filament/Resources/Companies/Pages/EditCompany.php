<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Services\SubscriptionService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['plan_id'] = $this->record->currentSubscription?->plan_id;

        return $data;
    }

    protected function afterSave(): void
    {
        app(SubscriptionService::class)->syncCompanyPlan(
            $this->record,
            (int) ($this->data['plan_id'] ?? 0),
            $this->data['subscription_end'] ?? null,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
