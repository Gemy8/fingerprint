<?php

namespace App\Filament\Resources\Shifts;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ShiftsStyle
{
    public static function register(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString('<style>' . self::css() . '</style>'),
        );
    }

    public static function css(): string
    {
        return <<<'CSS'
.rb-primary, .rb-soft, .rb-cancel, .rb-danger {
    border: 0 !important; outline: 0 !important; box-shadow: none !important;
    padding: 6px 16px !important; margin: 2px 3px !important;
}
.rb-primary { background: #4338ca !important; color: #fff !important; }
.rb-primary:hover { background: #3730a3 !important; }
.rb-primary span, .rb-primary svg { color: #fff !important; }
.rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
.rb-soft:hover { background: #a5b4fc !important; }
.rb-soft span, .rb-soft svg { color: #312e81 !important; }
.rb-cancel { background: #fff !important; color: #374151 !important; }
.rb-cancel:hover { background: #f3f4f6 !important; }
.rb-cancel span { color: #374151 !important; }
.rb-danger { background: #fee2e2 !important; color: #b91c1c !important; }
.rb-danger:hover { background: #fecaca !important; }
.rb-danger span, .rb-danger svg { color: #b91c1c !important; }
.fi-section, .fi-ta-ctn {
    background: #fff !important; border-radius: 12px !important;
    border-top: 4px solid #4338ca !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .08) !important;
}
.fi-section-header-heading { color: #312e81 !important; font-weight: 700 !important; }
.fi-ta-header-cell { background: #eef2ff !important; color: #312e81 !important; }
.fi-fo-field-label-content { color: #1f2937 !important; font-weight: 600 !important; }
.fi-ta-actions-cell .rb-soft, .fi-ta-actions-cell .rb-primary { display: inline-flex; }
CSS;
    }
}
