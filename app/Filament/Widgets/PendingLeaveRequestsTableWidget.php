<?php

namespace App\Filament\Widgets;

use App\Services\DashboardInsightsService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class PendingLeaveRequestsTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = [
        'md' => 4,
        'xl' => 4,
    ];

    protected static ?int $sort = 8;

    protected static ?string $heading = 'طلبات بانتظار الاعتماد';

    public function table(Table $table): Table
    {
        return $table
            ->query(app(DashboardInsightsService::class)->pendingLeaveRequestsQuery($this->pageFilters ?? []))
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10, 25])
            ->columns([
                TextColumn::make('employee.name')
                    ->label('الموظف')
                    ->searchable(),
                TextColumn::make('leave_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'annual' => 'سنوية',
                        'casual' => 'عارضة',
                        'sick' => 'مرضي',
                        'marriage' => 'زواج',
                        'death' => 'وفاة',
                        'mission' => 'مأمورية',
                        'permission' => 'إذن',
                        default => $state,
                    }),
                TextColumn::make('start_date')
                    ->label('من')
                    ->date('Y-m-d'),
                TextColumn::make('end_date')
                    ->label('إلى')
                    ->date('Y-m-d'),
                TextColumn::make('days_count')
                    ->label('الأيام')
                    ->placeholder('-'),
            ]);
    }
}
