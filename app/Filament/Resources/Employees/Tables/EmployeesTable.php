<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Shift;
use App\Support\EmployeeShiftSummary;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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

                TextColumn::make('today_shift')
                    ->label('وردية اليوم')
                    ->state(fn ($record): string => EmployeeShiftSummary::shiftNameForDate($record))
                    ->badge()
                    ->color(fn (string $state): string => in_array($state, [EmployeeShiftSummary::OFF_DAY, EmployeeShiftSummary::NONE], true) ? 'gray' : 'success'),

                TextColumn::make('shifts_display')
                    ->label('الورديات')
                    ->state(fn ($record): string => EmployeeShiftSummary::line($record))
                    ->limit(50)
                    ->tooltip(fn ($record): string => collect(EmployeeShiftSummary::lines($record))->implode(' | ')),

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
            ->filters([
                TernaryFilter::make('status')
                    ->label('الحالة')
                    ->placeholder('الكل')
                    ->trueLabel('نشط')
                    ->falseLabel('غير نشط'),

                SelectFilter::make('company_id')
                    ->label('الشركة')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('department_id')
                    ->label('القسم')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('shift')
                    ->label('الوردية')
                    ->multiple()
                    ->options(fn (): array => Shift::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $ids = array_filter((array) ($data['values'] ?? []), fn ($id) => filled($id));
                        if (isset($data['value']) && filled($data['value'])) {
                            $ids[] = $data['value'];
                        }

                        if ($ids === []) {
                            return $query;
                        }

                        return $query->where(fn (Builder $q) => $q
                            ->whereIn('employees.shift_id', $ids)
                            ->orWhereHas('shifts', fn (Builder $s) => $s->whereIn('shifts.id', $ids))
                            ->orWhereHas('shiftSchedules', fn (Builder $s) => $s->whereIn('shift_id', $ids)));
                    }),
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

