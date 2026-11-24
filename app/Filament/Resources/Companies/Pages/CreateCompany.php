<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Services\SubscriptionService;
use Filament\Resources\Pages\CreateRecord;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function afterCreate(): void
    {
        app(SubscriptionService::class)->syncCompanyPlan(
            $this->record,
            (int) ($this->data['plan_id'] ?? 0),
            $this->data['subscription_end'] ?? null,
        );
    }
}
