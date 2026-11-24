<?php

namespace App\Filament\Widgets;

use App\Services\AttendanceDailyReportService;
use App\Services\DashboardInsightsService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class AttendanceExceptionsTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 8,
    ];

    protected static ?int $sort = 7;

    protected static ?string $heading = 'أهم الاستثناءات';

    public function table(Table $table): Table
    {
        return $table
            ->query(app(DashboardInsightsService::class)->recentExceptionsQuery($this->pageFilters ?? []))
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10, 25])
            ->columns([
                TextColumn::make('work_date')
                    ->label('اليوم')
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('الموظف')
                    ->searchable(),
                TextColumn::make('employee.department.name')
                    ->label('القسم')
                    ->placeholder('-'),
                TextColumn::make('shift.name')
                    ->label('الوردية')
                    ->placeholder('-'),
                TextColumn::make('late_minutes')
                    ->label('تأخير')
                    ->placeholder('-'),
                TextColumn::make('overtime_minutes')
                    ->label('إضافي')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => app(AttendanceDailyReportService::class)->statusLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'absent', 'rejected_leave' => 'danger',
                        'wrong_shift' => 'warning',
                        'overtime' => 'primary',
                        default => 'gray',
                    }),
            ]);
    }
}
