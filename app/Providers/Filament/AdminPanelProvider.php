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
            // التنقل بين القوائم من غير إعادة تحميل الصفحة بالكامل: بيقلل اللاج
            // اللى كان بيحصل كل ما تتنقل بين صفحة وصفحة.
            ->spa()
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

                    /* ================= Dark mode (Basma) =================
                       Every rule below is scoped to html.dark.dark (the doubled class only raises
                       specificity so it can beat the page styles that use !important). Light mode is unchanged. */
                    html.dark.dark { color-scheme: dark; }

                    /* ---------- Filament surfaces (cards, tables, modals, dropdowns) ---------- */
                    html.dark.dark .fi-section,
                    html.dark.dark .fi-ta-ctn,
                    html.dark.dark .fi-modal-window,
                    html.dark.dark .fi-dropdown-panel,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.bulk-shift-page) .fi-section,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap) .fi-sc-section,
                    html.dark.dark :is(.fi-resource-plans,.fi-resource-roles,.fi-resource-users) :is(.fi-section,.fi-ta-ctn) {
                        background-color: #1f2937 !important;
                        border-color: #374151 !important;
                        box-shadow: 0 1px 3px rgba(0,0,0,.45) !important;
                    }
                    html.dark.dark .fi-section-header-heading,
                    html.dark.dark .fi-section-header-description,
                    html.dark.dark .fi-fo-field-label-content,
                    html.dark.dark .fi-ta-header-heading,
                    html.dark.dark .fi-ta-header-description { color: #e5e7eb !important; }

                    html.dark.dark .fi-ta-header-cell,
                    html.dark.dark :is(.fi-resource-plans,.fi-resource-roles,.fi-resource-users) .fi-ta-header-cell {
                        background-color: #312e81 !important;
                        color: #e0e7ff !important;
                    }
                    html.dark.dark .fi-ta-header-cell-sort-btn,
                    html.dark.dark .fi-ta-header-cell .fi-ta-header-cell-label { color: #e0e7ff !important; }
                    html.dark.dark .fi-ta-empty-state-heading, html.dark.dark .fi-ta-empty-state-description { color: #e5e7eb !important; }

                    /* ---------- Inputs ---------- */
                    html.dark.dark .fi-input-wrp,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.employee-conflict-card) .fi-input-wrp {
                        background-color: #111827 !important;
                        box-shadow: 0 0 0 1px #374151 !important;
                    }
                    html.dark.dark .fi-input-wrp:focus-within,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card) .fi-input-wrp:focus-within {
                        background-color: #0b1220 !important;
                        box-shadow: 0 0 0 2px #6366f1 !important;
                    }
                    html.dark.dark .fi-input,
                    html.dark.dark .fi-select-input,
                    html.dark.dark .fi-fo-select-native select { color: #e5e7eb !important; background-color: transparent !important; }

                    /* ---------- Shared action buttons (rb-*) ---------- */
                    html.dark.dark .rb-primary,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-primary { background-color: #4f46e5 !important; color: #fff !important; }
                    html.dark.dark .rb-primary:hover,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-primary:hover { background-color: #4338ca !important; }
                    html.dark.dark .rb-soft,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-soft { background-color: #312e81 !important; color: #c7d2fe !important; box-shadow: none !important; }
                    html.dark.dark .rb-soft:hover,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-soft:hover { background-color: #3730a3 !important; }
                    html.dark.dark .rb-cancel, html.dark.dark .rb-ghost,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) :is(.rb-cancel,.rb-ghost) { background-color: #1f2937 !important; color: #e5e7eb !important; box-shadow: inset 0 0 0 1px #4b5563 !important; }
                    html.dark.dark .rb-cancel:hover, html.dark.dark .rb-ghost:hover,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) :is(.rb-cancel,.rb-ghost):hover { background-color: #374151 !important; }
                    html.dark.dark .rb-danger,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-danger { background-color: #7f1d1d !important; color: #fecaca !important; }
                    html.dark.dark .rb-danger:hover,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-danger:hover { background-color: #991b1b !important; }
                    html.dark.dark .rb-green,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-green { background-color: #064e3b !important; color: #a7f3d0 !important; box-shadow: inset 0 0 0 1px #065f46 !important; }
                    html.dark.dark .rb-green:hover,
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap,.imp-card,.bulk-shift-page,.pay-status,.fi-ta-actions,.fi-ac,.fi-header-actions) .rb-green:hover { background-color: #065f46 !important; }
                    html.dark.dark .rb-sky,
                    html.dark.dark :is(.pay-status) .rb-sky { background-color: #0c4a6e !important; color: #bae6fd !important; }
                    html.dark.dark .rb-amber,
                    html.dark.dark :is(.pay-status) .rb-amber { background-color: #78350f !important; color: #fde68a !important; }
                    html.dark.dark .rb-approve { background-color: #059669 !important; color: #fff !important; }
                    html.dark.dark .rb-primary *, html.dark.dark .rb-soft *, html.dark.dark .rb-cancel *, html.dark.dark .rb-danger *,
                    html.dark.dark .rb-ghost *, html.dark.dark .rb-green *, html.dark.dark .rb-approve *, html.dark.dark .rb-sky *, html.dark.dark .rb-amber * { color: inherit !important; }

                    /* Grey header buttons ("شرح الصفحة" and friends) */
                    html.dark.dark .fi-header-actions .fi-btn:not([class*="fi-color-"]):not(.rb-primary):not(.rb-soft):not(.rb-cancel):not(.rb-danger):not(.rb-green) {
                        background-color: #374151 !important; color: #e5e7eb !important; box-shadow: none !important;
                    }

                    /* ---------- Report pages (attendance, department cost, loans, payroll) ---------- */
                    html.dark.dark :is(.report-wrap,.reports-wrap,.payroll-wrap) { color: #e5e7eb !important; }
                    html.dark.dark :is(.report-card,.reports-card,.payroll-card,.preview-card) {
                        background-color: #1f2937 !important; color: #e5e7eb !important;
                        box-shadow: 0 1px 3px rgba(0,0,0,.45), inset 0 4px 0 var(--rc-accent, var(--c, #818cf8)) !important;
                    }
                    html.dark.dark :is(.report-card,.reports-card,.payroll-card) .label { color: #9ca3af !important; }
                    html.dark.dark :is(.report-card,.reports-card,.payroll-card) .value { color: #f3f4f6 !important; }
                    html.dark.dark .report-card.good .value, html.dark.dark .reports-card.net .value, html.dark.dark .payroll-card.net .value { color: #6ee7b7 !important; }
                    html.dark.dark .report-card.bad .value, html.dark.dark .reports-card.deduct .value, html.dark.dark .payroll-card.deduct .value { color: #fca5a5 !important; }
                    html.dark.dark .report-card.warn .value { color: #fcd34d !important; }
                    html.dark.dark :is(.report-period,.report-chip,.payroll-chip,.reports-chip,.shift-pill,.mobile-net) { background-color: #312e81 !important; color: #c7d2fe !important; }
                    html.dark.dark .reports-chip.warm { background-color: #78350f !important; color: #fde68a !important; }
                    html.dark.dark .reports-chip.green { background-color: #064e3b !important; color: #a7f3d0 !important; }
                    html.dark.dark .reports-chip.red { background-color: #7f1d1d !important; color: #fecaca !important; }
                    html.dark.dark :is(.report-table-box,.reports-table-box,.payroll-table-box) { background-color: #1f2937 !important; color: #e5e7eb !important; box-shadow: 0 1px 3px rgba(0,0,0,.45), inset 0 4px 0 var(--c, #72a9c8) !important; }
                    html.dark.dark :is(.report-table,.reports-table,.payroll-table) thead th { background-color: #312e81 !important; color: #e0e7ff !important; }
                    html.dark.dark :is(.report-table,.reports-table,.payroll-table) tbody td { background-color: #1f2937 !important; color: #e5e7eb !important; }
                    html.dark.dark :is(.report-table,.reports-table,.payroll-table) tbody tr:nth-child(even) td { background-color: #172033 !important; }
                    html.dark.dark :is(.report-table,.reports-table,.payroll-table) tbody tr:hover td { background-color: #243244 !important; }
                    html.dark.dark .report-table .shift-cell { color: #cbd5e1 !important; }
                    html.dark.dark .report-loading .bar { background-color: #312e81 !important; }
                    html.dark.dark .report-loading .txt { color: #9ca3af !important; }
                    html.dark.dark .state.active { background-color: #064e3b !important; color: #a7f3d0 !important; }
                    html.dark.dark .state.inactive { background-color: #7f1d1d !important; color: #fecaca !important; }
                    html.dark.dark .mobile-card { background-color: #1f2937 !important; box-shadow: 0 1px 3px rgba(0,0,0,.45) !important; }
                    html.dark.dark .mobile-name, html.dark.dark .mobile-grid .v { color: #f3f4f6 !important; }
                    html.dark.dark .mobile-code, html.dark.dark .mobile-grid .k { color: #9ca3af !important; }
                    html.dark.dark .plus { color: #6ee7b7 !important; }
                    html.dark.dark .minus { color: #fca5a5 !important; }
                    html.dark.dark .net { color: #a5b4fc !important; }

                    /* ---------- Attendance file upload / conflicts page ---------- */
                    html.dark.dark .imp-card, html.dark.dark .import-preview-head, html.dark.dark .employee-conflict-card, html.dark.dark .imp-loading-box {
                        background-color: #1f2937 !important; box-shadow: 0 1px 3px rgba(0,0,0,.45), inset 0 4px 0 #818cf8 !important;
                    }
                    html.dark.dark .imp-card--green { box-shadow: 0 1px 3px rgba(0,0,0,.45), inset 0 4px 0 #34d399 !important; }
                    html.dark.dark .imp-card-icon { background-color: #312e81 !important; color: #c7d2fe !important; }
                    html.dark.dark .imp-card-title h2, html.dark.dark .import-preview-title, html.dark.dark .employee-conflict-card__name { color: #f3f4f6 !important; }
                    html.dark.dark .imp-card-title p, html.dark.dark .imp-success-text, html.dark.dark .import-preview-text, html.dark.dark .employee-conflict-card__code { color: #9ca3af !important; }
                    html.dark.dark .imp-success-title { color: #6ee7b7 !important; }
                    html.dark.dark .imp-actions { border-top-color: #374151 !important; }
                    html.dark.dark .import-preview-badge { background-color: #3f3521 !important; color: #fcd34d !important; }
                    html.dark.dark .import-preview-counter { background-color: #312e81 !important; }
                    html.dark.dark .import-preview-counter--green { background-color: #0f2f22 !important; }
                    html.dark.dark .import-preview-counter--blue { background-color: #0f2430 !important; }
                    html.dark.dark .import-preview-counter--amber { background-color: #3a2f1c !important; }
                    html.dark.dark .import-preview-counter-label { color: #9ca3af !important; }
                    html.dark.dark .import-preview-counter-value { color: #f3f4f6 !important; }
                    html.dark.dark .employee-conflict-card__head { background-color: #172033 !important; }
                    html.dark.dark .employee-conflict-pill { background-color: #1f2937 !important; color: #93c5fd !important; }
                    html.dark.dark .employee-conflict-select { background-color: #111827 !important; color: #e5e7eb !important; box-shadow: 0 0 0 1px #374151 !important; }
                    html.dark.dark .employee-conflict-table thead th, html.dark.dark .employee-conflict-inner thead th { background-color: #172033 !important; color: #9ca3af !important; }
                    html.dark.dark .employee-conflict-table tbody td, html.dark.dark .employee-conflict-inner tbody td { color: #d1d5db !important; border-top-color: #374151 !important; }
                    html.dark.dark .employee-conflict-table tbody tr:hover { background-color: #243244 !important; }
                    html.dark.dark .employee-conflict-inner tbody tr:nth-child(even) { background-color: #1b2534 !important; }
                    html.dark.dark .employee-conflict-inner { box-shadow: 0 0 0 1px #374151 !important; }
                    html.dark.dark .imp-loading-overlay { background-color: rgba(2,6,23,.78) !important; }

                    /* ---------- Device sync review ---------- */
                    html.dark.dark .sync-review-head, html.dark.dark .sync-review-card-head, html.dark.dark .sync-review-table th,
                    html.dark.dark .sync-review-changes th { background-color: #172033 !important; }
                    html.dark.dark .sync-review-stat, html.dark.dark .sync-review-card { background-color: #1f2937 !important; }
                    html.dark.dark .sync-review-stat span, html.dark.dark .sync-review-code, html.dark.dark .sync-review-table th,
                    html.dark.dark .sync-review-changes th { color: #9ca3af !important; }
                    html.dark.dark .sync-review-stat strong, html.dark.dark .sync-review-name { color: #f3f4f6 !important; }
                    html.dark.dark .sync-review-table tr:nth-child(even) { background-color: #1b2534 !important; }
                    html.dark.dark .sync-review-select { background-color: #111827 !important; color: #e5e7eb !important; }

                    /* ---------- Bulk shift calendar ---------- */
                    html.dark.dark .employee-date-calendar { background-color: #1f2937 !important; }
                    html.dark.dark .employee-date-calendar__title { color: #c7d2fe !important; }
                    html.dark.dark .employee-date-calendar__nav { background-color: #312e81 !important; color: #c7d2fe !important; }
                    html.dark.dark .employee-date-calendar__nav:hover { background-color: #3730a3 !important; }
                    html.dark.dark .employee-date-calendar__weekday, html.dark.dark .employee-date-calendar__summary { color: #9ca3af !important; }
                    html.dark.dark .employee-date-calendar__day { background-color: #111827 !important; color: #e5e7eb !important; border-color: #374151 !important; }
                    html.dark.dark .employee-date-calendar__day:hover { background-color: #312e81 !important; border-color: #6366f1 !important; }
                    html.dark.dark .employee-date-calendar__day.is-selected { background-color: #4f46e5 !important; border-color: #4f46e5 !important; color: #fff !important; }
                    html.dark.dark .bulk-shift-page .fi-section-header-heading { color: #c7d2fe !important; }
                    html.dark.dark .bulk-shift-page .fi-section-header-description { color: #9ca3af !important; }

                    /* ---------- Payroll approval strip ---------- */
                    html.dark.dark .pay-status { background-color: #1f2937 !important; box-shadow: 0 1px 3px rgba(0,0,0,.45) !important; }
                    html.dark.dark .pay-status .pill.draft { background-color: #78350f !important; color: #fde68a !important; }
                    html.dark.dark .pay-status .pill.approved { background-color: #064e3b !important; color: #a7f3d0 !important; }
                    html.dark.dark .pay-status .pill.paid { background-color: #0c4a6e !important; color: #bae6fd !important; }
                    html.dark.dark .pay-status .when { color: #9ca3af !important; }

                    /* ---------- Help page ---------- */
                    html.dark.dark .help-btn-soft { background-color: #064e3b !important; color: #a7f3d0 !important; }
                    html.dark.dark .help-btn-soft:hover { background-color: #065f46 !important; }

                    /* ---------- Dashboard announcement card ---------- */
                    html.dark.dark [style*="linear-gradient(135deg, #dcfce7"], html.dark.dark [style*="linear-gradient(135deg, #fef3c7"],
                    html.dark.dark [style*="linear-gradient(135deg, #fee2e2"], html.dark.dark [style*="linear-gradient(135deg, #dbeafe"] {
                        background: linear-gradient(135deg, #1f2937, #111827) !important;
                        border-color: #374151 !important;
                        box-shadow: 0 8px 24px -18px rgba(0,0,0,.8) !important;
                    }
                    html.dark.dark [style*="linear-gradient(135deg, #dcfce7"] *,
                    html.dark.dark [style*="linear-gradient(135deg, #fef3c7"] *,
                    html.dark.dark [style*="linear-gradient(135deg, #fee2e2"] *,
                    html.dark.dark [style*="linear-gradient(135deg, #dbeafe"] * { color: #e5e7eb !important; }
                    html.dark.dark [style*="rgba(255,255,255,.72)"], html.dark.dark [style*="rgba(255,255,255,.74)"] { background: rgba(255,255,255,.12) !important; }
                    html.dark.dark .fi-input-wrp.fi-disabled { background-color: #111827 !important; box-shadow: 0 0 0 1px #374151 !important; }
                    html.dark.dark .fi-input-wrp.fi-disabled .fi-input, html.dark.dark .fi-input-wrp.fi-disabled .fi-select-input { color: #9ca3af !important; }

                    /* Section headers keep the page ground, not a light tint */
                    html.dark.dark .fi-section-header { background-color: transparent !important; }

                    /* Attendance status pills are inline-styled spans from AttendancesTable */
                    html.dark.dark span[style*="#dcfce7"] { background: #064e3b !important; color: #a7f3d0 !important; }
                    html.dark.dark span[style*="#fee2e2"] { background: #7f1d1d !important; color: #fecaca !important; }
                    html.dark.dark span[style*="#fef3c7"] { background: #78350f !important; color: #fde68a !important; }
                    html.dark.dark span[style*="#ffedd5"] { background: #7c2d12 !important; color: #fed7aa !important; }
                    html.dark.dark span[style*="#fef2f2"] { background: #7f1d1d !important; color: #fecaca !important; }
                    html.dark.dark span[style*="#fff7ed"] { background: #7c2d12 !important; color: #fed7aa !important; }
                    html.dark.dark span[style*="#dbeafe"] { background: #1e3a8a !important; color: #dbeafe !important; }
                    html.dark.dark span[style*="#e0f2fe"] { background: #0c4a6e !important; color: #bae6fd !important; }
                    html.dark.dark span[style*="#f3f4f6"] { background: #374151 !important; color: #e5e7eb !important; }

                    /* Attendance page has its own high-specificity header tint */
                    html.dark.dark .fi-page.fi-resource-attendances .fi-ta-table thead th,
                    html.dark.dark .fi-page.fi-resource-attendances .fi-ta-table thead .fi-ta-header-cell {
                        background-color: #312e81 !important;
                        color: #e0e7ff !important;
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






