<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Concerns\ResolvesCompanyField;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Services\AttendanceCalendarService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ListAttendances extends ListRecords
{
    use ResolvesCompanyField;

    protected static string $resource = AttendanceResource::class;

    public function getExtraBodyAttributes(): array
    {
        return [
            'class' => 'attendance-list-page',
        ];
    }

    public function boot(): void
    {
        // Page-level CSS rendered inside this page only (no dependency on <body> class or the panel head hook).
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>' . self::pageCss() . '</style>'),
            scopes: static::class,
        );
    }

    private static function pageCss(): string
    {
        return <<<'CSS'
/* ===== Attendance records page (الحضور والانصراف): same calm indigo identity as the report pages. ===== */
    /* Table card: white, r18, soft shadow, thin indigo top strip. */
    .fi-page.fi-resource-attendances .fi-ta-ctn {
        border: none !important;
        border-radius: 18px !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -14px rgba(79, 70, 229, .18), inset 0 4px 0 #818cf8 !important;
        padding-top: 4px;
    }

    /* Calm hairline under the toolbar / header. */
    .fi-page.fi-resource-attendances .fi-ta-header-toolbar,
    .fi-page.fi-resource-attendances .fi-ta-header {
        border-color: #f1f5f9 !important;
    }

    /* Tinted table header row. */
    .fi-page.fi-resource-attendances .fi-ta-table thead th,
    .fi-page.fi-resource-attendances .fi-ta-table thead .fi-ta-header-cell {
        background-color: #eef2ff !important;
        color: #3730a3 !important;
        font-weight: 700 !important;
    }

    /* Rounded inputs (table search + filter form). */
    .fi-page.fi-resource-attendances .fi-input-wrp {
        border-radius: 12px !important;
        background: #f8fafc;
    }

    .fi-page.fi-resource-attendances .fi-input-wrp:focus-within {
        box-shadow: 0 0 0 3px rgba(129, 140, 248, .25) !important;
    }

    /* Buttons: one identity (indigo), soft variants for secondary actions. */
    .fi-page.fi-resource-attendances .fi-btn {
        border-radius: 12px !important;
        font-weight: 600;
        transition: background .15s, box-shadow .15s;
    }

    .fi-page.fi-resource-attendances .rb-primary {
        background: #6366f1 !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(99, 102, 241, .28) !important;
    }

    .fi-page.fi-resource-attendances .rb-primary:hover {
        background: #4f46e5 !important;
    }

    .fi-page.fi-resource-attendances .rb-soft {
        background: #c7d2fe !important;
        color: #312e81 !important;
        border: 1px solid #a5b4fc !important;
        box-shadow: none !important;
    }

    .fi-page.fi-resource-attendances .rb-soft:hover {
        background: #a5b4fc !important;
    }

    .fi-page.fi-resource-attendances .rb-ghost {
        background: #ffffff !important;
        color: #475569 !important;
        box-shadow: inset 0 0 0 1px #e2e8f0 !important;
    }

    .fi-page.fi-resource-attendances .rb-ghost:hover {
        background: #f8fafc !important;
    }

    .fi-page.fi-resource-attendances .rb-green {
        background: #ecfdf5 !important;
        color: #047857 !important;
        box-shadow: inset 0 0 0 1px #a7f3d0 !important;
    }

    .fi-page.fi-resource-attendances .rb-green:hover {
        background: #d1fae5 !important;
    }

    /* Inline record actions may render as links, not fi-btn: give them a pill shape. */
    .fi-page.fi-resource-attendances .fi-ta-actions .rb-green,
    .fi-page.fi-resource-attendances .fi-ta-actions .rb-ghost {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 600;
    }
CSS;
    }

    public function mount(): void
    {
        parent::mount();

        app(AttendanceCalendarService::class)->syncCurrentMonth();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncMonth')
                ->label('تحديث أيام الشهر')
                ->icon('heroicon-m-arrow-path')
                ->extraAttributes(['class' => 'rb-soft'])
                ->action(function (): void {
                    $created = app(AttendanceCalendarService::class)->syncCurrentMonth();

                    Notification::make()
                        ->title('تم تحديث أيام الشهر')
                        ->body('تم إنشاء ' . $created . ' سجل حضور/راحة/غياب جديد.')
                        ->success()
                        ->send();
                }),
            Action::make('createOfficialHoliday')
                ->label('إضافة إجازة رسمية')
                ->icon('heroicon-m-calendar-days')
                ->extraAttributes(['class' => 'rb-soft'])
                ->visible(fn (): bool => $this->canManageOfficialHolidays())
                ->url(fn (): string => OfficialHolidayResource::getUrl('create', [
                    'company_id' => $this->selectedCompanyId() ?? self::defaultCompanyId(),
                    'holiday_date' => now()->toDateString(),
                ])),
            CreateAction::make()
                ->extraAttributes(['class' => 'rb-primary']),
        ];
    }

    private function canManageOfficialHolidays(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->hasRole('super_admin') || $user?->can('official_holidays.manage'));
    }

    private function selectedCompanyId(): ?int
    {
        $companyId = request()->integer('tableFilters.company_id.value');

        return $companyId > 0 ? $companyId : null;
    }
}

