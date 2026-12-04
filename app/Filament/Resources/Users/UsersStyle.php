<?php

namespace App\Filament\Resources\Users;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class UsersStyle
{
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString('<style>' . static::css() . '</style>'),
        );
    }

    public static function css(): string
    {
        return <<<'CSS'
.fi-resource-users .rb-btn { border: 0 !important; outline: 0 !important; box-shadow: none !important; padding: 6px 16px; margin: 2px 3px; }
.fi-resource-users .rb-primary { background: #4f46e5 !important; color: #fff !important; }
.fi-resource-users .rb-primary:hover { background: #4338ca !important; }
.fi-resource-users .rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
.fi-resource-users .rb-soft:hover { background: #a5b4fc !important; }
.fi-resource-users .rb-cancel { background: #fff !important; color: #374151 !important; }
.fi-resource-users .rb-cancel:hover { background: #f3f4f6 !important; }
.fi-resource-users .rb-danger { background: #fee2e2 !important; color: #b91c1c !important; }
.fi-resource-users .rb-danger:hover { background: #fecaca !important; }
.fi-resource-users .fi-section,
.fi-resource-users .fi-ta-ctn { background: #fff; border-radius: 12px; border: 0; border-top: 4px solid #4f46e5; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.fi-resource-users .fi-ta-header-cell { background: #eef2ff; color: #312e81; }
.fi-resource-users .fi-ta-actions .fi-btn,
.fi-resource-users .fi-ta-actions .fi-link { border: 0; outline: 0; box-shadow: none; padding: 4px 10px; margin: 2px 3px; }
CSS;
    }
}
