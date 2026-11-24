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
use App\Filament\Widgets\SuperAdminSubscriptionExpiryChartWidget;
use App\Services\DashboardInsightsService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'لوحة التحكم';

    protected static ?string $title = 'لوحة التحكم';

    public function mount(): void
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

    public function filtersForm(Schema $schema): Schema
    {
        if ($this->isSuperAdmin()) {
            return $schema->components([]);
        }

        return $schema
            ->components([
                Section::make('مرشحات التحليل')
                    ->description('اختر الشركة والفترة لعرض مؤشرات الأداء والتشغيل بشكل واضح.')
                    ->compact()
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'dashboard-filters-panel'])
                    ->schema([
                        // Select::make('company_id')
                        //     ->label('الشركة')
                        //     ->options(app(DashboardInsightsService::class)->companyOptions())
                        //     ->searchable()
                        //     ->required(),
                        DatePicker::make('period_start')
                            ->label('من')
                            ->required(),
                        DatePicker::make('period_end')
                            ->label('إلى')
                            
                            ->required(),
                    ])
                    ->columns([
                        'md' => 3,
                        'xl' => 3,
                    ]),
                    
            ]);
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
            return [];
        }

        return [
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

        return [
            CompanySubscriptionOverviewWidget::class,
            OperationsStatsOverviewWidget::class,
            AttendanceTrendChartWidget::class,
            LeaveStatusChartWidget::class,
            PayrollCompositionChartWidget::class,
            DepartmentCostChartWidget::class,
            AttendanceExceptionsTableWidget::class,
            PendingLeaveRequestsTableWidget::class,
        ];
    }

    protected function isSuperAdmin(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }
}
