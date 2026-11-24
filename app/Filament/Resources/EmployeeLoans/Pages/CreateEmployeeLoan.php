<?php

namespace App\Filament\Resources\EmployeeLoans\Pages;

use App\Filament\Resources\EmployeeLoans\EmployeeLoanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeLoan extends CreateRecord
{
    protected static string $resource = EmployeeLoanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (((float) ($data['monthly_installment'] ?? 0)) <= 0 && (int) ($data['installment_months'] ?? 0) > 0) {
            $data['monthly_installment'] = round(((float) $data['amount']) / (int) $data['installment_months'], 2);
        }

        return $data;
    }
}

