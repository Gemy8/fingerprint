<?php

namespace App\Filament\Resources\EmployeeLoans\Pages;

use App\Filament\Resources\EmployeeLoans\EmployeeLoanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class EditEmployeeLoan extends EditRecord
{
    protected static string $resource = EmployeeLoanResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>body.loan-form-page .fi-section{background:#fff!important;border-radius:14px!important;border:1px solid #e5e7eb!important;border-top:4px solid #6366f1!important;box-shadow:0 1px 6px rgba(15,23,42,.06)!important;overflow:hidden}body.loan-form-page .fi-section-header{background:#eef2ff!important;padding:12px 18px!important}body.loan-form-page .fi-section-header-heading{color:#312e81!important;font-weight:700!important}body.loan-form-page .fi-fo-field-label-content,body.loan-form-page .fi-fo-field-wrp label span{color:#1f2937!important}body.loan-form-page .fi-input-wrp{border-radius:10px!important;background:#fff!important}body.loan-form-page .fi-input,body.loan-form-page .fi-select-input{color:#111827!important}body.loan-form-page .rb-primary{background:#4338ca!important;color:#fff!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important;border:0!important;outline:none!important;box-shadow:none!important}body.loan-form-page .rb-primary:hover{background:#3730a3!important}body.loan-form-page .rb-soft{background:#c7d2fe!important;color:#312e81!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important;border:0!important;outline:none!important;box-shadow:none!important}body.loan-form-page .rb-soft:hover{background:#a5b4fc!important}body.loan-form-page .rb-cancel{background:#fff!important;color:#374151!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important;border:0!important;outline:none!important;box-shadow:none!important}body.loan-form-page .rb-cancel:hover{background:#f3f4f6!important}body.loan-form-page .rb-danger{background:#fee2e2!important;color:#991b1b!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important;border:0!important;outline:none!important;box-shadow:none!important}body.loan-form-page .rb-danger:hover{background:#fecaca!important}body.loan-form-page .fi-form-actions,body.loan-form-page .fi-ac{gap:8px!important}</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'loan-form-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->extraAttributes(['class' => 'rb-danger']),
        ];
    }

    protected function getSaveFormAction(): \Filament\Actions\Action
    {
        return parent::getSaveFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (((float) ($data['monthly_installment'] ?? 0)) <= 0 && (int) ($data['installment_months'] ?? 0) > 0) {
            $data['monthly_installment'] = round(((float) $data['amount']) / (int) $data['installment_months'], 2);
        }

        return $data;
    }
}
