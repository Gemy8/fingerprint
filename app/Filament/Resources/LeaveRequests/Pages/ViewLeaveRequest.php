<?php

namespace App\Filament\Resources\LeaveRequests\Pages;

use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ViewLeaveRequest extends ViewRecord
{
    protected static string $resource = LeaveRequestResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>body.leave-form-page .fi-section{background:#fff!important;border-radius:14px!important;border:1px solid #e5e7eb!important;border-top:4px solid #6366f1!important;box-shadow:0 1px 6px rgba(15,23,42,.06)!important;overflow:hidden}body.leave-form-page .fi-section-header{background:#eef2ff!important;padding:12px 18px!important}body.leave-form-page .fi-section-header-heading{color:#312e81!important;font-weight:700!important}body.leave-form-page .fi-fo-field-label-content,body.leave-form-page .fi-fo-field-wrp label span{color:#1f2937!important}body.leave-form-page .fi-input-wrp{border-radius:10px!important;background:#fff!important}body.leave-form-page .fi-input,body.leave-form-page .fi-select-input{color:#111827!important}body.leave-form-page .rb-primary,body.leave-form-page .rb-soft,body.leave-form-page .rb-cancel,body.leave-form-page .rb-danger{border:0!important;outline:none!important;box-shadow:none!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important}body.leave-form-page .rb-primary{background:#4338ca!important;color:#fff!important}body.leave-form-page .rb-primary:hover{background:#3730a3!important}body.leave-form-page .rb-soft{background:#c7d2fe!important;color:#312e81!important}body.leave-form-page .rb-soft:hover{background:#a5b4fc!important}body.leave-form-page .rb-cancel{background:#fff!important;color:#374151!important}body.leave-form-page .rb-cancel:hover{background:#f3f4f6!important}body.leave-form-page .rb-danger{background:#fee2e2!important;color:#991b1b!important}body.leave-form-page .rb-danger:hover{background:#fecaca!important}body.leave-form-page .fi-form-actions,body.leave-form-page .fi-ac{gap:8px!important}</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'leave-form-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
