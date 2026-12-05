<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\IllustratedAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\EnsureFilamentUserCanAccessPanel;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->maxContentWidth(Width::Full)
            ->login(Login::class)
            ->profile(isSimple: false)
            ->resourceCreatePageRedirect('index')
            ->colors([
                'primary' => Color::Orange,
            ])
            ->font('Cairo')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                <style>
                    @media (hover: none) and (pointer: coarse) {
                        input, select, textarea, .fi-input, .fi-select-input {
                            font-size: 16px !important;
                        }
                    }
                </style>
                <script>
                    (function () {
                        var m = document.querySelector('meta[name=viewport]');
                        var c = 'width=device-width, initial-scale=1, maximum-scale=1';
                        if (m) { m.setAttribute('content', c); }
                        else { m = document.createElement('meta'); m.name = 'viewport'; m.content = c; document.head.appendChild(m); }
                    })();
                </script>
HTML),
            )
            ->defaultAvatarProvider(IllustratedAvatarProvider::class)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                <meta property="og:type" content="website">
                <meta property="og:site_name" content="بصمة">
                <meta property="og:locale" content="ar_AR">
                <meta property="og:title" content="بصمة">
                <meta property="og:description" content="نظام إدارة الحضور والانصراف">
                <meta property="og:url" content="https://fingerprint.gdwal.com/">
                <meta property="og:image" content="https://fingerprint.gdwal.com/images/logo-share-wide.png?v=2">
                <meta property="og:image:secure_url" content="https://fingerprint.gdwal.com/images/logo-share-wide.png?v=2">
                <meta property="og:image:type" content="image/png">
                <meta property="og:image:width" content="512">
                <meta property="og:image:height" content="276">
                <meta name="twitter:card" content="summary_large_image">
                <meta name="theme-color" content="#ffffff">
                <link rel="apple-touch-icon" sizes="180x180" href="/images/icons/icon-180.png">
                <link rel="icon" type="image/png" sizes="192x192" href="/images/icons/icon-192.png">
                <meta name="apple-mobile-web-app-capable" content="yes">
                <meta name="mobile-web-app-capable" content="yes">
                <meta name="apple-mobile-web-app-title" content="بصمة">
                <meta name="apple-mobile-web-app-status-bar-style" content="default">
                <link rel="manifest" href="/manifest.json">

<style>
    html {
        font-size: 83% !important;
    }

    .fi-ta-table tbody tr:nth-child(odd) td,
    .fi-ta-table tbody tr:nth-child(odd) th {
        background-color: rgba(248, 250, 252, 0.94);
    }

    .fi-ta-table tbody tr:nth-child(even) td,
    .fi-ta-table tbody tr:nth-child(even) th {
        background-color: rgba(241, 245, 249, 0.88);
    }

    .dark .fi-ta-table tbody tr:nth-child(odd) td,
    .dark .fi-ta-table tbody tr:nth-child(odd) th {
        background-color: rgba(15, 23, 42, 0.82);
    }

    .dark .fi-ta-table tbody tr:nth-child(even) td,
    .dark .fi-ta-table tbody tr:nth-child(even) th {
        background-color: rgba(30, 41, 59, 0.86);
    }

    /* Calm light-grey row highlight on hover. */
    .fi-ta-table tbody tr:hover td,
    .fi-ta-table tbody tr:hover th {
        background-color: rgb(243, 244, 246);
        transition: background-color 120ms ease;
    }

    .dark .fi-ta-table tbody tr:hover td,
    .dark .fi-ta-table tbody tr:hover th {
        background-color: rgb(55, 65, 81);
    }

    /* White sidebar in light mode, with calm grey hover and active states. */
    html:not(.dark) .fi-sidebar {
        background-color: #ffffff !important;
    }

    html.dark .fi-sidebar {
        background-color: #111827 !important;
    }

    /* Thin, rounded scrollbar for the sidebar scroll area. */
    html:not(.dark) .fi-sidebar,
    html:not(.dark) .fi-sidebar-nav {
        scrollbar-width: thin !important;
        scrollbar-color: #cbd5e1 transparent !important;
    }

    html:not(.dark) .fi-sidebar::-webkit-scrollbar,
    html:not(.dark) .fi-sidebar-nav::-webkit-scrollbar {
        width: 6px !important;
        height: 6px !important;
    }

    html:not(.dark) .fi-sidebar::-webkit-scrollbar-track,
    html:not(.dark) .fi-sidebar-nav::-webkit-scrollbar-track {
        background: transparent !important;
    }

    html:not(.dark) .fi-sidebar::-webkit-scrollbar-thumb,
    html:not(.dark) .fi-sidebar-nav::-webkit-scrollbar-thumb {
        background-color: #cbd5e1 !important;
        border: 1px solid transparent !important;
        border-radius: 999px !important;
        background-clip: content-box !important;
    }

    html:not(.dark) .fi-sidebar::-webkit-scrollbar-thumb:hover,
    html:not(.dark) .fi-sidebar-nav::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8 !important;
    }

    html.dark .fi-sidebar,
    html.dark .fi-sidebar-nav {
        scrollbar-width: thin !important;
        scrollbar-color: #4b5563 transparent !important;
    }

    html.dark .fi-sidebar::-webkit-scrollbar,
    html.dark .fi-sidebar-nav::-webkit-scrollbar {
        width: 6px !important;
        height: 6px !important;
    }

    html.dark .fi-sidebar::-webkit-scrollbar-track,
    html.dark .fi-sidebar-nav::-webkit-scrollbar-track {
        background: transparent !important;
    }

    html.dark .fi-sidebar::-webkit-scrollbar-thumb,
    html.dark .fi-sidebar-nav::-webkit-scrollbar-thumb {
        background-color: #4b5563 !important;
        border: 1px solid transparent !important;
        border-radius: 999px !important;
        background-clip: content-box !important;
    }

    html.dark .fi-sidebar::-webkit-scrollbar-thumb:hover,
    html.dark .fi-sidebar-nav::-webkit-scrollbar-thumb:hover {
        background-color: #6b7280 !important;
    }

    /* In RTL the sidebar's page-facing edge is its left edge. */
    html:not(.dark) .fi-sidebar {
        box-shadow: -4px 0 12px -4px #0f172a33 !important;
    }

    html.dark .fi-sidebar {
        box-shadow: -4px 0 12px -4px #00000066 !important;
    }

    html:not(.dark) .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover {
        background-color: #f3f4f6 !important;
    }

    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover {
        color: #ea580c !important;
    }

    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #ea580c !important;
    }

    html:not(.dark) .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover,
    html:not(.dark) .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #1f2937 !important;
    }

    html.dark .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover {
        background-color: #374151 !important;
    }

    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    html.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #fb923c !important;
    }

    html.dark .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover,
    html.dark .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    html.dark .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #f9fafb !important;
    }

    /* Group header background includes the label and its collapse arrow. */
    html:not(.dark) .fi-sidebar-group-btn {
        background-color: rgb(191, 174, 255, 0.3) !important;
        color: #000000 !important;
        box-sizing: border-box;
        width: 100%;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
    }

    html:not(.dark) .fi-sidebar-group-label {
        color: #000000 !important;
        background-color: transparent !important;
        font-weight: 700 !important;
    }

    html:not(.dark) .fi-sidebar-group-collapse-btn,
    html:not(.dark) .fi-sidebar-group-collapse-btn:hover,
    html:not(.dark) .fi-sidebar-group-collapse-btn:focus {
        color: #000000 !important;
        background-color: transparent !important;
    }

    html:not(.dark) .fi-sidebar-group-collapse-btn svg {
        color: #000000 !important;
    }

    html.dark .fi-sidebar-group-btn {
        background-color: #37354a !important;
        color: #f9fafb !important;
        box-sizing: border-box;
        width: 100%;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
    }

    html.dark .fi-sidebar-group-label {
        color: #f9fafb !important;
        background-color: transparent !important;
        font-weight: 700 !important;
    }

    html.dark .fi-sidebar-group-collapse-btn,
    html.dark .fi-sidebar-group-collapse-btn:hover,
    html.dark .fi-sidebar-group-collapse-btn:focus {
        color: #f9fafb !important;
        background-color: transparent !important;
    }

    html.dark .fi-sidebar-group-collapse-btn svg {
        color: #f9fafb !important;
    }

    /* Slightly deepen the Filament page ground in light mode only. */
    html:not(.dark) .fi-body {
        background-color: #f4f5f9 !important;
    }
   
</style>
HTML),
            )
            ->renderHook(
                'panels::page.header.actions.after',
                fn (): string => view('filament.partials.page-tutorial-button')->render(),
            )
            ->brandName('بصمة')
            ->brandLogo(asset('images/logo.png'))
            ->darkModeBrandLogo(asset('images/logo-dark.png'))
            ->favicon(asset('images/favicon.png'))
            ->brandLogoHeight('1.8rem')
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                EnsureFilamentUserCanAccessPanel::class,
            ]);
    }
}





