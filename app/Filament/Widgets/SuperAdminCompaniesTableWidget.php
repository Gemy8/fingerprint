<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use App\Services\SuperAdminDashboardService;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class SuperAdminCompaniesTableWidget extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 4;

    protected static ?string $heading = 'إدارة الشركات والاشتراكات';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(app(SuperAdminDashboardService::class)->companiesQuery())
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50])
            ->recordUrl(fn (Company $record): string => CompanyResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currentSubscription.plan.name')
                    ->label('الخطة')
                    ->placeholder('بدون خطة')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('employees_count')
                    ->label('الموظفون')
                    ->formatStateUsing(function ($state, Company $record): string {
                        $limit = (int) ($record->currentSubscription?->plan?->employee_limit ?? $record->employee_limit ?? 0);

                        return number_format((int) $state) . ' / ' . ($limit > 0 ? number_format($limit) : '-');
                    }),
                TextColumn::make('currentSubscription.plan.price')
                    ->label('السعر')
                    ->money('EGP')
                    ->placeholder('-'),
                TextColumn::make('currentSubscription.end_date')
                    ->label('نهاية الاشتراك')
                    ->date('Y-m-d')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('days_left')
                    ->label('المتبقي')
                    ->state(function (Company $record): string {
                        $endDate = $record->currentSubscription?->end_date ?? $record->subscription_end;

                        if (! $endDate) {
                            return '-';
                        }

                        $days = (int) now('Africa/Cairo')->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false);

                        return $days < 0 ? 'منتهي منذ ' . abs($days) . ' يوم' : $days . ' يوم';
                    })
                    ->badge()
                    ->color(function (Company $record): string {
                        $endDate = $record->currentSubscription?->end_date ?? $record->subscription_end;

                        if (! $endDate) {
                            return 'gray';
                        }

                        $days = now('Africa/Cairo')->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false);

                        return match (true) {
                            $days < 0 => 'danger',
                            $days <= 7 => 'warning',
                            default => 'success',
                        };
                    }),
                IconColumn::make('status')
                    ->label('نشطة')
                    ->boolean(),
            ]);
    }
}
