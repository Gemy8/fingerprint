<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\View\PanelsRenderHook;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\HtmlString;

class EditDepartment extends EditRecord
{
    protected static string $resource = DepartmentResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
body.dept-form-page .rb-primary, body.dept-form-page .rb-soft, body.dept-form-page .rb-cancel, body.dept-form-page .rb-danger {
    border: 0 !important; outline: 0 !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
    padding: 6px 16px !important; margin: 2px 3px !important; border-radius: 8px !important; font-weight: 600 !important; transition: background-color 120ms ease;
}
body.dept-form-page .rb-primary { background: #4338ca !important; color: #fff !important; }
body.dept-form-page .rb-primary:hover { background: #3730a3 !important; }
body.dept-form-page .rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
body.dept-form-page .rb-soft:hover { background: #a5b4fc !important; }
body.dept-form-page .rb-cancel { background: #fff !important; color: #374151 !important; }
body.dept-form-page .rb-cancel:hover { background: #f3f4f6 !important; }
body.dept-form-page .rb-danger { background: #fee2e2 !important; color: #991b1b !important; }
body.dept-form-page .rb-danger:hover { background: #fecaca !important; }
body.dept-form-page .rb-primary span, body.dept-form-page .rb-primary svg { color: #fff !important; }
body.dept-form-page .rb-soft span, body.dept-form-page .rb-soft svg { color: #312e81 !important; }
body.dept-form-page .rb-cancel span, body.dept-form-page .rb-cancel svg { color: #374151 !important; }
body.dept-form-page .rb-danger span, body.dept-form-page .rb-danger svg { color: #991b1b !important; }
body.dept-form-page .fi-section { background: #fff !important; border-radius: 12px !important; border: 0 !important; border-top: 4px solid #4338ca !important; box-shadow: 0 1px 4px rgba(15,23,42,.10) !important; }
body.dept-form-page .fi-section-header-heading { color: #312e81 !important; font-weight: 700 !important; }
</style>
HTML),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'dept-form-page'];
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
