<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AttendanceExceptionsTableWidget;
use App\Filament\Widgets\DashboardAnnouncementWidget;
use App\Filament\Widgets\AttendanceTrendChartWidget;
use App\Filament\Widgets\CompanySubscriptionOverviewWidget;
use App\Filament\Widgets\DepartmentCostChartWidget;
use App\Filament\Widgets\ExecutiveOverviewWidget;
use App\Filament\Widgets\LeaveStatusChartWidget;
use App\Filament\Widgets\OperationsStatsOverviewWidget;
use App\Filament\Widgets\PendingLeaveRequestsTableWidget;
use App\Filament\Widgets\PayrollCompositionChartWidget;
use App\Filament\Widgets\SuperAdminCompaniesTableWidget;
use App\Filament\Widgets\SuperAdminHeroWidget;
use App\Filament\Widgets\SuperAdminPlanDistributionChartWidget;
use App\Filament\Widgets\SuperAdminStatsOverviewWidget;
use App\Filament\Widgets\TodayAttendanceTableWidget;
use App\Filament\Widgets\TodayOverviewWidget;
use App\Filament\Widgets\WelcomeBannerWidget;
use App\Filament\Widgets\SuperAdminSubscriptionExpiryChartWidget;
use App\Services\DashboardInsightsService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Livewire\Component as LivewireComponent;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'لوحة التحكم';

    protected static ?string $title = 'لوحة التحكم';

    public function mount(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): string => $this->filtersPanelStyles(),
            scopes: static::class,
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): string => $this->widgetsStyles(),
            scopes: static::class,
        );

        if ($this->isSuperAdmin()) {
            $this->filters = [];

            return;
        }

        $companyId = app(DashboardInsightsService::class)->normalizeFilters([])['company_id'];
        $todayCairo = now('Africa/Cairo');

        $this->filters = [
            'company_id' => $companyId,
            'period_start' => $todayCairo->copy()->startOfMonth()->toDateString(),
            'period_end' => $todayCairo->toDateString(),
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        if ($this->isSuperAdmin() || ! $this->canUseAnalysisFilters()) {
            return $schema->components([]);
        }

        return $schema
            ->components([
                Section::make('مرشحات التحليل')
                    ->description('حدد الفترة الزمنية لمراجعة مؤشرات الأداء والتشغيل.')
                    ->icon('heroicon-o-funnel')
                    ->compact()
                    ->columnSpanFull()
                    ->extraAttributes([
                        'class' => 'dash-filters',
                        'style' => 'width:100%;',
                    ])
                    ->afterHeader([
                        Action::make('resetDashboardFilters')
                            ->label('إعادة ضبط')
                            ->icon('heroicon-o-arrow-path')
                            ->color('primary')
                            ->outlined()
                            ->button()
                            ->action(fn (LivewireComponent $livewire) => $livewire->resetDashboardFilters()),
                    ])
                    ->schema([
                        // Select::make('company_id')
                        //     ->label('الشركة')
                        //     ->options(app(DashboardInsightsService::class)->companyOptions())
                        //     ->searchable()
                        //     ->required(),
                        DatePicker::make('period_start')
                            ->label('من تاريخ')
                            ->required(),
                        DatePicker::make('period_end')
                            ->label('إلى تاريخ')
                            ->required(),
                    ])
                    ->columns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
            ]);
    }

    protected function filtersPanelStyles(): string
    {
        return <<<'HTML'
<style>
    .dash-filters {
        background: #ffffff !important;
        border: none !important;
        border-radius: 18px !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -10px rgba(79, 70, 229, .18), inset 0 4px 0 #6366f1 !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-color: transparent !important;
        padding-top: 4px;
        overflow: hidden;
    }
    .dash-filters .fi-section-header {
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }
    .dash-filters .fi-section-header-icon {
        width: 2.5rem;
        height: 2.5rem;
        padding: 9px;
        border-radius: 12px;
        background: #eef2ff;
        color: #4f46e5 !important;
        flex-shrink: 0;
    }
    .dash-filters .fi-section-header-heading {
        font-weight: 700;
        color: #1e293b;
    }
    .dash-filters .fi-section-header-description {
        color: #64748b;
        font-size: .8rem;
    }
    .dash-filters .fi-fo-field-label-content {
        font-weight: 600;
        color: #475569;
    }
    .dash-filters .fi-input-wrp {
        border-radius: 12px;
        background: #f8fafc;
        box-shadow: 0 0 0 1px #e2e8f0;
        transition: box-shadow .15s ease, background .15s ease;
    }
    .dash-filters .fi-input-wrp:focus-within {
        background: #ffffff;
        box-shadow: 0 0 0 2px #6366f1;
    }
    .dash-filters .fi-btn {
        border-radius: 12px;
        font-weight: 600;
    }
    .dark .dash-filters {
        background: rgba(30, 41, 59, .9) !important;
        box-shadow: 0 8px 24px -10px rgba(0, 0, 0, .5), inset 0 4px 0 #818cf8 !important;
    }
    .dark .dash-filters .fi-section-header-icon {
        background: rgba(129, 140, 248, .16);
        color: #a5b4fc !important;
    }
    .dark .dash-filters .fi-section-header-heading { color: #f1f5f9; }
    .dark .dash-filters .fi-section-header-description { color: #94a3b8; }
    .dark .dash-filters .fi-fo-field-label-content { color: #cbd5e1; }
    .dark .dash-filters .fi-input-wrp {
        background: rgba(15, 23, 42, .6);
        box-shadow: 0 0 0 1px rgba(148, 163, 184, .25);
    }
    @media (max-width: 640px) {
        .dash-filters .fi-section-header { flex-direction: column; align-items: stretch; }
        .dash-filters .fi-section-header .fi-btn { width: 100%; justify-content: center; }
    }
</style>
HTML;
    }

    protected function widgetsStyles(): string
    {
        return <<<'HTML'
<style>
    .fi-wi-stats-overview-stat,
    .fi-wi-chart .fi-section,
    .fi-wi-table:not(:has(.today-la)) .fi-ta-ctn {
        --dash-accent: #818cf8;
        --dash-tint: #eef2ff;
        background: #ffffff !important;
        border: none !important;
        border-radius: 18px !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -12px rgba(79, 70, 229, .18), inset 0 4px 0 var(--dash-accent) !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -12px color-mix(in srgb, var(--dash-accent) 28%, transparent), inset 0 4px 0 var(--dash-accent) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-color: transparent !important;
        overflow: hidden;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .fi-wi-stats-overview-stat:nth-child(1) { --dash-accent: #6bbf9a; --dash-tint: #edf8f2; }
    .fi-wi-stats-overview-stat:nth-child(2) { --dash-accent: #72a9c8; --dash-tint: #eef6fa; }
    .fi-wi-stats-overview-stat:nth-child(3) { --dash-accent: #e3b56e; --dash-tint: #fbf5e9; }
    .fi-wi-stats-overview-stat:nth-child(4) { --dash-accent: #dc8b87; --dash-tint: #fbefee; }
    .fi-wi-stats-overview-stat:nth-child(5) { --dash-accent: #78b7a8; --dash-tint: #edf7f4; }
    .fi-wi-stats-overview-stat:nth-child(6) { --dash-accent: #a895c9; --dash-tint: #f4f0f8; }

    .fi-wi-chart:has([data-chart-type="line"]) .fi-section { --dash-accent: #8295d1; --dash-tint: #f0f3fb; }
    .fi-wi-chart:has([data-chart-type="doughnut"]) .fi-section { --dash-accent: #a895c9; --dash-tint: #f4f0f8; }
    .fi-wi-chart:has([data-chart-type="polarArea"]) .fi-section { --dash-accent: #78b7a8; --dash-tint: #edf7f4; }
    .fi-wi-chart:has([data-chart-type="bar"]) .fi-section { --dash-accent: #72b7b1; --dash-tint: #edf7f6; }

    /* The dashboard renders the exceptions table, then pending leave requests. */
    .fi-wi-table:nth-child(2 of .fi-wi-table) .fi-ta-ctn { --dash-accent: #dda09a; --dash-tint: #fbf1ef; }
    .fi-wi-table:nth-child(3 of .fi-wi-table) .fi-ta-ctn { --dash-accent: #e3b56e; --dash-tint: #fbf5e9; }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 14px 28px -12px rgba(79, 70, 229, .25), inset 0 4px 0 var(--dash-accent) !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 14px 28px -12px color-mix(in srgb, var(--dash-accent) 36%, transparent), inset 0 4px 0 var(--dash-accent) !important;
    }
    .fi-wi-stats-overview-stat { padding: 1.25rem 1.25rem 1rem !important; }
    .fi-wi-stats-overview-stat-label { color: #64748b !important; font-weight: 600; font-size: .8rem; }
    .fi-wi-stats-overview-stat-value { color: #0f172a !important; font-weight: 800; letter-spacing: -.01em; }
    .fi-wi-stats-overview-stat-description { font-weight: 600; font-size: .78rem; }
    .fi-wi-chart .fi-section { padding-top: 4px; }
    .fi-wi-chart .fi-section-header {
        background: var(--dash-tint);
        border-radius: 14px;
        margin: .5rem .5rem .75rem;
        padding: .75rem 1rem;
    }
    .fi-wi-chart .fi-section-header-heading,
    .fi-wi-table .fi-ta-header-heading { color: #1e293b !important; font-weight: 700; }
    .fi-wi-chart .fi-section-header-description,
    .fi-wi-table .fi-ta-header-description { color: #64748b !important; font-size: .8rem; }
    .fi-wi-table:not(:has(.today-la)) .fi-ta-ctn { padding-top: 4px; }
    .fi-wi-table .fi-ta-header-ctn { border: none !important; }
    .fi-wi-table .fi-ta-table thead tr { background: var(--dash-tint, #f1f5f9) !important; }
    .fi-wi-table .fi-ta-header-cell { color: #64748b !important; font-weight: 700; font-size: .75rem; }
    .fi-wi-table .fi-ta-row:hover { background: #f1f5f9 !important; }
    .fi-wi-table .fi-ta-cell { white-space: nowrap; }
    .fi-wi-table .fi-ta-content { overflow-x: auto; }
    .fi-wi-table .fi-badge { border-radius: 999px; font-weight: 600; }
    .fi-wi-table .fi-pagination { padding: .5rem 1rem; }
    .dark .fi-wi-stats-overview-stat,
    .dark .fi-wi-chart .fi-section,
    .dark .fi-wi-table:not(:has(.today-la)) .fi-ta-ctn {
        background: rgba(30, 41, 59, .9) !important;
        box-shadow: 0 8px 24px -12px rgba(0, 0, 0, .5), inset 0 4px 0 var(--dash-accent) !important;
    }
    .dark .fi-wi-chart .fi-section-header { background: color-mix(in srgb, var(--dash-accent) 15%, #1e293b); }
    .dark .fi-wi-stats-overview-stat-label { color: #94a3b8 !important; }
    .dark .fi-wi-stats-overview-stat-value { color: #f1f5f9 !important; }
    .dark .fi-wi-chart .fi-section-header-heading,
    .dark .fi-wi-table .fi-ta-header-heading { color: #f1f5f9 !important; }
    .dark .fi-wi-table .fi-ta-table thead tr { background: color-mix(in srgb, var(--dash-accent) 13%, #0f172a) !important; }
    .dark .fi-wi-table .fi-ta-row:hover { background: rgba(148, 163, 184, .1) !important; }
    @media (max-width: 640px) {
        .fi-wi-stats-overview-stat { padding: 1rem !important; }
        .fi-wi-stats-overview-stat-value { font-size: 1.5rem !important; }
        .fi-wi-chart .fi-section, .fi-wi-table:not(:has(.today-la)) .fi-ta-ctn { border-radius: 16px !important; }
    }

    /* ===== شكل التحميل =====
       الويدجت بتتحمّل لوحدها بعد ما الصفحة تظهر، وكانت بتبان ككروت فاضية.
       هنا بنرسم هيكل خفيف بنفس ألوان الموقع لحد ما المحتوى يوصل. */
    .fi-loading-section {
        position: relative;
        min-height: 200px;
        padding: 1.15rem 1.25rem !important;
        background: #ffffff !important;
        border: none !important;
        border-radius: 18px !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -12px rgba(79, 70, 229, .14), inset 0 4px 0 #e2e8f0 !important;
        overflow: hidden;
    }
    /* أول كارت في الشبكة هو البانر/الهيرو، وطوله أكبر من الباقي. */
    .fi-grid > .fi-loading-section:nth-child(2) { min-height: 300px; }
    .fi-loading-section::before {
        content: "";
        position: absolute;
        inset: 0;
        background-repeat: no-repeat;
        background-image:
            linear-gradient(#e6ecf5, #e6ecf5),
            linear-gradient(#eaf0f7, #eaf0f7),
            linear-gradient(#f2f6fb, #f2f6fb),
            linear-gradient(#f2f6fb, #f2f6fb);
        background-size: 8.5rem .8rem, 4.5rem 1.5rem, 12rem .65rem, 9rem .65rem;
        background-position: right 1.25rem top 1.3rem, right 1.25rem top 2.55rem, right 1.25rem top 4.6rem, right 1.25rem top 5.6rem;
        animation: rb-skeleton-pulse 1.6s ease-in-out infinite;
    }
    .fi-loading-section::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(100deg, transparent 25%, rgba(148, 163, 184, .16) 50%, transparent 75%);
        transform: translateX(-120%);
        animation: rb-skeleton-sweep 1.6s ease-in-out infinite;
    }
    @keyframes rb-skeleton-pulse { 0%, 100% { opacity: .7; } 50% { opacity: 1; } }
    @keyframes rb-skeleton-sweep { 0% { transform: translateX(-120%); } 100% { transform: translateX(120%); } }
    .dark .fi-loading-section {
        background: rgba(30, 41, 59, .9) !important;
        box-shadow: 0 8px 24px -12px rgba(0, 0, 0, .5), inset 0 4px 0 #334155 !important;
    }
    .dark .fi-loading-section::before {
        background-image:
            linear-gradient(rgba(148, 163, 184, .22), rgba(148, 163, 184, .22)),
            linear-gradient(rgba(148, 163, 184, .14), rgba(148, 163, 184, .14)),
            linear-gradient(rgba(148, 163, 184, .10), rgba(148, 163, 184, .10)),
            linear-gradient(rgba(148, 163, 184, .10), rgba(148, 163, 184, .10));
    }
    .dark .fi-loading-section::after { background: linear-gradient(100deg, transparent 25%, rgba(148, 163, 184, .12) 50%, transparent 75%); }
    @media (prefers-reduced-motion: reduce) {
        .fi-loading-section::before, .fi-loading-section::after { animation: none; }
    }
</style>
HTML;
    }

    public function resetDashboardFilters(): void
    {
        if ($this->isSuperAdmin()) {
            $this->filters = [];

            return;
        }

        $companyId = app(DashboardInsightsService::class)->normalizeFilters([])['company_id'];
        $todayCairo = now('Africa/Cairo');

        $this->filters = [
            'company_id' => $companyId,
            'period_start' => $todayCairo->copy()->startOfMonth()->toDateString(),
            'period_end' => $todayCairo->toDateString(),
        ];
    }

    public function getColumns(): int | array
    {
        return [
            'md' => 4,
            'xl' => 12,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->isSuperAdmin()) {
            return [
                WelcomeBannerWidget::class,
            ];
        }

        return [
            WelcomeBannerWidget::class,
            DashboardAnnouncementWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 1;
    }

    public function getWidgets(): array
    {
        if ($this->isSuperAdmin()) {
            return [
                SuperAdminHeroWidget::class,
                SuperAdminStatsOverviewWidget::class,
                SuperAdminPlanDistributionChartWidget::class,
                SuperAdminSubscriptionExpiryChartWidget::class,
                SuperAdminCompaniesTableWidget::class,
            ];
        }

        $widgets = [
            TodayOverviewWidget::class,
            TodayAttendanceTableWidget::class,
            CompanySubscriptionOverviewWidget::class,
            OperationsStatsOverviewWidget::class,
            AttendanceTrendChartWidget::class,
            LeaveStatusChartWidget::class,
            PayrollCompositionChartWidget::class,
            DepartmentCostChartWidget::class,
            AttendanceExceptionsTableWidget::class,
            PendingLeaveRequestsTableWidget::class,
        ];

        $user = auth()->user();

        return array_values(array_filter(
            $widgets,
            function (string $widget) use ($user): bool {
                $permission = self::WIDGET_PERMISSIONS[$widget] ?? null;

                return $permission === null || (bool) ($user && $user->can($permission));
            },
        ));
    }

    /**
     * كل بلوك فى اللوحة بيظهر لصاحب الصلاحية اللى بيعرض بياناتها.
     * أى بلوك مش موجود هنا ظاهر لكل المستخدمين (زي كارت الترحيب).
     */
    protected const WIDGET_PERMISSIONS = [
        TodayAttendanceTableWidget::class => 'attendance.view',
        CompanySubscriptionOverviewWidget::class => 'companies.view',
        AttendanceTrendChartWidget::class => 'attendance.view',
        AttendanceExceptionsTableWidget::class => 'attendance.view',
        LeaveStatusChartWidget::class => 'leave.view',
        PayrollCompositionChartWidget::class => 'payroll.view',
        DepartmentCostChartWidget::class => 'payroll.view',
        PendingLeaveRequestsTableWidget::class => 'leave.approve',
    ];

    protected function isSuperAdmin(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    // فلاتر التحليل بتخص مؤشرات الحضور والمرتبات والإجازات، فمش منطقي تظهر لحد
    // مالوش صلاحية على أي واحد منهم.
    protected function canUseAnalysisFilters(): bool
    {
        $user = auth()->user();

        return (bool) ($user && (
            $user->can('attendance.view')
            || $user->can('payroll.view')
            || $user->can('leave.view')
        ));
    }
}

