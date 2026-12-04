<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompaniesStyle;
use App\Filament\Resources\Companies\CompanyResource;
use App\Services\SubscriptionService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    public function boot(): void
    {
        CompaniesStyle::register();
    }

    protected function afterCreate(): void
    {
        app(SubscriptionService::class)->syncCompanyPlan(
            $this->record,
            (int) ($this->data['plan_id'] ?? 0),
            $this->data['subscription_end'] ?? null,
        );
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->extraAttributes(['class' => 'rb-soft']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }
}
