<?php

namespace App\Filament\Resources\DashboardAnnouncements;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class AnnouncementsStyle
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
            fn () => new HtmlString('<style>' . static::css() . '</style>'),
        );
    }

    public static function css(): string
    {
        return <<<'CSS'
.rb-primary, .rb-soft, .rb-cancel, .rb-danger {
    border: 0 !important; outline: none !important; box-shadow: none !important;
    padding: 6px 16px !important; margin: 2px 3px !important; border-radius: 8px !important;
}
.rb-primary { background: #4f46e5 !important; color: #fff !important; }
.rb-primary:hover { background: #4338ca !important; }
.rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
.rb-soft:hover { background: #a5b4fc !important; }
.rb-cancel { background: #fff !important; color: #374151 !important; }
.rb-cancel:hover { background: #f3f4f6 !important; }
.rb-danger { background: #fee2e2 !important; color: #b91c1c !important; }
.rb-danger:hover { background: #fecaca !important; }
.fi-section {
    background: #fff !important; border-radius: 12px !important;
    border-top: 4px solid #4f46e5 !important;
    box-shadow: 0 1px 3px rgba(0,0,0,.08) !important;
}
.fi-ta-ctn { background: #fff !important; border-radius: 12px !important; border-top: 4px solid #4f46e5 !important; box-shadow: 0 1px 3px rgba(0,0,0,.08) !important; }
.fi-ta-header-cell { background: #eef2ff !important; color: #312e81 !important; }
CSS;
    }
}
