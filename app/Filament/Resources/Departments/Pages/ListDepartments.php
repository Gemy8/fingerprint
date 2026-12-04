<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\View\PanelsRenderHook;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\HtmlString;

class ListDepartments extends ListRecords
{
    protected static string $resource = DepartmentResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
body.dept-list-page .rb-primary, body.dept-list-page .rb-soft, body.dept-list-page .rb-cancel, body.dept-list-page .rb-danger {
    border: 0 !important; outline: 0 !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
    padding: 6px 16px !important; margin: 2px 3px !important; border-radius: 8px !important; font-weight: 600 !important; transition: background-color 120ms ease;
}
body.dept-list-page .rb-primary { background: #4338ca !important; color: #fff !important; }
body.dept-list-page .rb-primary:hover { background: #3730a3 !important; }
body.dept-list-page .rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
body.dept-list-page .rb-soft:hover { background: #a5b4fc !important; }
body.dept-list-page .rb-cancel { background: #fff !important; color: #374151 !important; }
body.dept-list-page .rb-cancel:hover { background: #f3f4f6 !important; }
body.dept-list-page .rb-danger { background: #fee2e2 !important; color: #991b1b !important; }
body.dept-list-page .rb-danger:hover { background: #fecaca !important; }
body.dept-list-page .rb-primary span, body.dept-list-page .rb-primary svg { color: #fff !important; }
body.dept-list-page .rb-soft span, body.dept-list-page .rb-soft svg { color: #312e81 !important; }
body.dept-list-page .rb-cancel span, body.dept-list-page .rb-cancel svg { color: #374151 !important; }
body.dept-list-page .rb-danger span, body.dept-list-page .rb-danger svg { color: #991b1b !important; }
body.dept-list-page .fi-ta-ctn { background: #fff !important; border-radius: 12px !important; border: 0 !important; border-top: 4px solid #4338ca !important; box-shadow: 0 1px 4px rgba(15,23,42,.10) !important; }
body.dept-list-page .fi-ta-header-cell { background: #eef2ff !important; color: #312e81 !important; }
body.dept-list-page .fi-ta-actions-cell .fi-ta-actions { gap: 2px; }
</style>
HTML),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'dept-list-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
