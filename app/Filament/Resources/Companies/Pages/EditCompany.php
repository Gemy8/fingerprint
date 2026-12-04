<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompaniesStyle;
use App\Filament\Resources\Companies\CompanyResource;
use App\Services\SubscriptionService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    public function boot(): void
    {
        CompaniesStyle::register();
    }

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
