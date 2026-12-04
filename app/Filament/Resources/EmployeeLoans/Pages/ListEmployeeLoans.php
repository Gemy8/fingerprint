<?php

namespace App\Filament\Resources\EmployeeLoans\Pages;

use App\Filament\Resources\EmployeeLoans\EmployeeLoanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ListEmployeeLoans extends ListRecords
{
    protected static string $resource = EmployeeLoanResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>body.loan-list-page .fi-ta-ctn{background:#fff!important;border-radius:14px!important;border:1px solid #e5e7eb!important;border-top:4px solid #6366f1!important;box-shadow:0 1px 6px rgba(15,23,42,.06)!important;overflow:hidden}body.loan-list-page .fi-ta-header-cell{background:#eef2ff!important}body.loan-list-page .fi-ta-header-cell,body.loan-list-page .fi-ta-header-cell *{color:#312e81!important;font-weight:700!important}body.loan-list-page .fi-ta-row:hover{background:#f3f4f6!important}body.loan-list-page .rb-primary{background:#4338ca!important;color:#fff!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important;border:0!important;outline:none!important;box-shadow:none!important}body.loan-list-page .rb-primary:hover{background:#3730a3!important}body.loan-list-page .fi-header .fi-ac{gap:8px!important;padding:2px 0!important}</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'loan-list-page'];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->extraAttributes(['class' => 'rb-primary'])];
    }
}
