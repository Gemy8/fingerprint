<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\EnsureFilamentUserCanAccessPanel;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
                <meta property="og:title" content="بصمة">
                <meta property="og:description" content="نظام إدارة الحضور والانصراف">
				<meta property="og:image" content="https://fingerprint.gdwal.com/images/logo-share-wide.png">
				<meta property="og:image:width" content="1200">
				<meta property="og:image:height" content="630">
                <link rel="apple-touch-icon" sizes="180x180" href="images/icons/icon-180.png">
                <meta name="apple-mobile-web-app-capable" content="yes">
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
   
</style>
HTML),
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

