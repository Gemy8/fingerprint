<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use App\Services\AttendanceDailyReportService;
use App\Services\DashboardInsightsService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAttendanceTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.today-late-absent-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -10;

    public function table(Table $table): Table
    {
        $companyId = app(DashboardInsightsService::class)->normalizeFilters($this->pageFilters ?? [])['company_id'];
        $todayDate = now('Africa/Cairo')->toDateString();

        $nowrap = ['style' => 'white-space:nowrap'];

        return $table
            ->query(
                Attendance::query()
                    ->with(['employee.department', 'shift'])
                    ->where('company_id', $companyId)
                    ->whereBetween('work_date', [$todayDate, $todayDate])
                    ->where(function (Builder $query): void {
                        $query->where('status', 'absent')
                            ->orWhere('late_minutes', '>', 0);
                    })
                    ->orderByDesc('late_minutes')
            )
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10, 25])
            ->emptyStateHeading('لا يوجد متأخرون أو غائبون اليوم')
            ->emptyStateIcon('heroicon-o-face-smile')
            ->columns([
                TextColumn::make('employee.name')
                    ->label('الموظف')
                    ->searchable()
                    ->weight('bold')
                    ->extraCellAttributes($nowrap),
                TextColumn::make('employee.department.name')
                    ->label('القسم')
                    ->placeholder('-')
                    ->color('gray')
                    ->extraCellAttributes($nowrap),
                TextColumn::make('shift.name')
                    ->label('الوردية')
                    ->placeholder('-')
                    ->color('gray')
                    ->extraCellAttributes($nowrap),
                TextColumn::make('check_in_time')
                    ->label('الدخول')
                    ->dateTime('H:i')
                    ->placeholder('-')
                    ->extraCellAttributes($nowrap),
                TextColumn::make('late_minutes')
                    ->label('التأخير')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => (int) $state > 0
                        ? sprintf('%02d:%02d', intdiv((int) $state, 60), (int) $state % 60)
                        : '-')
                    ->color(fn ($state): string => (int) $state > 0 ? 'warning' : 'gray')
                    ->extraCellAttributes($nowrap),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->icon(fn (string $state): ?string => match ($state) {
                        'absent' => 'heroicon-m-x-circle',
                        'late' => 'heroicon-m-clock',
                        default => null,
                    })
                    ->formatStateUsing(fn (string $state): string => app(AttendanceDailyReportService::class)->statusLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'absent' => 'danger',
                        'late' => 'warning',
                        default => 'gray',
                    }),
            ]);
    }
}

