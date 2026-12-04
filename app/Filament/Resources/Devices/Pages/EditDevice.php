<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Devices\DeviceResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class EditDevice extends EditRecord
{
    protected static string $resource = DeviceResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): string => new HtmlString('<style>' . self::pageCss() . '</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return [
            'class' => 'device-page',
        ];
    }

    private static function pageCss(): string
    {
        return <<<'CSS'
.fi-resource-devices .rb-primary{background:#4338ca!important;color:#fff!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
.fi-resource-devices .rb-primary:hover{background:#3730a3!important}
.fi-resource-devices .rb-soft{background:#c7d2fe!important;color:#312e81!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
.fi-resource-devices .rb-soft:hover{background:#a5b4fc!important}
.fi-resource-devices .rb-cancel{background:#fff!important;color:#374151!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
.fi-resource-devices .rb-cancel:hover{background:#f3f4f6!important}
.fi-resource-devices .rb-danger{background:#fee2e2!important;color:#991b1b!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
.fi-resource-devices .rb-danger:hover{background:#fecaca!important}
.fi-resource-devices .fi-section{background:#fff!important;border-top:3px solid #6366f1!important;border-radius:14px!important;box-shadow:0 1px 3px rgba(79,70,229,.08)!important;overflow:hidden}
.fi-resource-devices .fi-section-header{background:#eef2ff!important;border-bottom:1px solid #e0e7ff!important}
.fi-resource-devices .fi-section-header-heading{color:#312e81!important;font-weight:700!important}
.fi-resource-devices .fi-input-wrp,.fi-resource-devices .fi-select-input{border-radius:10px!important}
CSS;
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
