<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('employee_code')
                    ->label('الكود')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('اسم الموظف')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('department.name')
                    ->label('القسم')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('shifts_display')
                    ->label('الورديات')
                    ->state(function ($record): string {
                        if ($record->shiftSchedules->isNotEmpty()) {
                            $days = [
                                'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
                                'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
                            ];

                            return $record->shiftSchedules->map(fn ($schedule) => ($schedule->shift?->name ?? 'وردية')
                                .' ('.($schedule->start_date
                                    ? $schedule->start_date->format('Y/m/d').' - '.($schedule->end_date ?? $schedule->start_date)->format('Y/m/d')
                                    : collect($schedule->days ?? [])->map(fn ($day) => $days[$day] ?? $day)->implode('، ')).')')
                                ->implode(' — ');
                        }

                        $names = collect([$record->shift?->name])
                            ->merge($record->relationLoaded('shifts') ? $record->shifts->pluck('name') : $record->shifts()->pluck('name'))
                            ->filter()
                            ->unique()
                            ->values();

                        return $names->isNotEmpty() ? $names->implode('، ') : 'بدون';
                    })
                    ->wrap(),

                TextColumn::make('overtime_hour_rate')
                    ->label('ساعة الإضافية')
                    ->money('EGP')
                    ->toggleable(),

                TextColumn::make('insurance_deduction')
                    ->label('التأمينات الاجتماعية')
                    ->money('EGP')
                    ->toggleable(),

                TextColumn::make('monthly_bonus')
                    ->label('مكافأة شهرية')
                    ->money('EGP')
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('status')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->recordUrl(fn ($record): string => EmployeeResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
