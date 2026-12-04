<?php

namespace App\Filament\Resources\PayrollAdjustments\Pages;

use App\Filament\Resources\PayrollAdjustments\PayrollAdjustmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ListPayrollAdjustments extends ListRecords
{
    protected static string $resource = PayrollAdjustmentResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>body.adjust-list-page .fi-ta-ctn{background:#fff!important;border-radius:14px!important;border:1px solid #e5e7eb!important;border-top:4px solid #6366f1!important;box-shadow:0 1px 6px rgba(15,23,42,.06)!important;overflow:hidden}body.adjust-list-page .fi-ta-header-cell{background:#eef2ff!important}body.adjust-list-page .fi-ta-header-cell,body.adjust-list-page .fi-ta-header-cell *{color:#312e81!important;font-weight:700!important}body.adjust-list-page .fi-ta-row:hover{background:#f3f4f6!important}body.adjust-list-page .fi-header .fi-ac{gap:8px!important;padding:2px 0!important}body.adjust-list-page .rb-primary,body.adjust-list-page .rb-soft,body.adjust-list-page .rb-cancel,body.adjust-list-page .rb-danger{border:0!important;outline:none!important;box-shadow:none!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important}body.adjust-list-page .rb-primary{background:#4338ca!important;color:#fff!important}body.adjust-list-page .rb-primary:hover{background:#3730a3!important}body.adjust-list-page .rb-soft{background:#c7d2fe!important;color:#312e81!important}body.adjust-list-page .rb-soft:hover{background:#a5b4fc!important}body.adjust-list-page .rb-cancel{background:#fff!important;color:#374151!important}body.adjust-list-page .rb-cancel:hover{background:#f3f4f6!important}body.adjust-list-page .rb-danger{background:#fee2e2!important;color:#991b1b!important}body.adjust-list-page .rb-danger:hover{background:#fecaca!important}body.adjust-list-page .fi-form-actions,body.adjust-list-page .fi-ac{gap:8px!important}</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'adjust-list-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
