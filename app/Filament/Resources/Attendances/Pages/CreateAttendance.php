<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Resources\Attendances\AttendanceResource;
use App\Models\AttendanceAudit;
use App\Services\AttendanceAuditService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class CreateAttendance extends CreateRecord
{
    protected static string $resource = AttendanceResource::class;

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
            'class' => 'attendance-form-page',
        ];
    }

    private static function pageCss(): string
    {
        return <<<'CSS'

body.attendance-form-page .fi-section{background:#fff!important;border-top:3px solid #6366f1!important;border-radius:14px!important;box-shadow:0 1px 3px rgba(79,70,229,.08)!important;overflow:hidden}
body.attendance-form-page .fi-section-header{background:#eef2ff!important;border-bottom:1px solid #e0e7ff!important}
body.attendance-form-page .fi-section-header-heading{color:#312e81!important;font-weight:700!important}
body.attendance-form-page .fi-input-wrp,body.attendance-form-page .fi-select-input,body.attendance-form-page .fi-fo-textarea{border-radius:10px!important}
body.attendance-form-page .rb-primary{background:#4338ca!important;color:#fff!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
body.attendance-form-page .rb-primary:hover{background:#3730a3!important}
body.attendance-form-page .rb-soft{background:#c7d2fe!important;color:#312e81!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
body.attendance-form-page .rb-soft:hover{background:#a5b4fc!important}
body.attendance-form-page .rb-cancel{background:#fff!important;color:#374151!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
body.attendance-form-page .rb-cancel:hover{background:#f3f4f6!important}
body.attendance-form-page .rb-danger{background:#fee2e2!important;color:#991b1b!important;border-radius:10px!important;box-shadow:none!important;border:0!important;outline:none!important}
body.attendance-form-page .rb-danger:hover{background:#fecaca!important}
CSS;
    }

    protected function afterCreate(): void
    {
        $service = app(AttendanceAuditService::class);

        $service->record(
            AttendanceAudit::ACTION_CREATED,
            $this->record,
            [],
            $service->snapshot($this->record),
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

