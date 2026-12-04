<?php

namespace App\Filament\Resources\Employees;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class EmployeesStyle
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
.fi-btn.rb-primary, .fi-btn.rb-soft, .fi-btn.rb-cancel, .fi-btn.rb-danger {
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    padding: 6px 16px !important;
    margin: 2px 3px !important;
}
.fi-btn.rb-primary { background: #4f46e5 !important; color: #fff !important; }
.fi-btn.rb-primary:hover { background: #4338ca !important; }
.fi-btn.rb-soft { background: #c7d2fe !important; color: #312e81 !important; }
.fi-btn.rb-soft:hover { background: #a5b4fc !important; }
.fi-btn.rb-cancel { background: #fff !important; color: #374151 !important; }
.fi-btn.rb-cancel:hover { background: #f3f4f6 !important; }
.fi-btn.rb-danger { background: #fee2e2 !important; color: #b91c1c !important; }
.fi-btn.rb-danger:hover { background: #fecaca !important; }
.fi-btn.rb-primary svg, .fi-btn.rb-soft svg, .fi-btn.rb-cancel svg, .fi-btn.rb-danger svg { color: inherit !important; }
.fi-section, .fi-ta-ctn {
    background: #fff !important;
    border: 0 !important;
    border-top: 4px solid #6366f1 !important;
    border-radius: 12px !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, .08) !important;
    overflow: hidden;
}
.fi-ta-header-cell { background: #eef2ff !important; color: #312e81 !important; }
CSS;
    }
}
