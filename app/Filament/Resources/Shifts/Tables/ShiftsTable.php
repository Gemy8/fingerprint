<?php

namespace App\Filament\Resources\Shifts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable(),

                TextColumn::make('name')
                    ->label('الوردية')
                    ->searchable(),

                TextColumn::make('start_time')
                    ->label('البداية')
                    ->time('H:i'),

                TextColumn::make('end_time')
                    ->label('النهاية')
                    ->time('H:i'),

                TextColumn::make('late_after')
                    ->label('السماح'),

                TextColumn::make('overtime_max_hours')
                    ->label('أقصى ساعات إضافية'),

                ColorColumn::make('color')
                    ->label('اللون'),

                TextColumn::make('working_days')
                    ->label('أيام العمل')
                    ->getStateUsing(function ($record): string {
                        $days = [
                            'saturday' => 'سبت',
                            'sunday' => 'أحد',
                            'monday' => 'اثنين',
                            'tuesday' => 'ثلاثاء',
                            'wednesday' => 'أربعاء',
                            'thursday' => 'خميس',
                            'friday' => 'جمعة',
                        ];

                        return collect($record->working_days ?: [])
                            ->map(fn ($day) => $days[$day] ?? $day)
                            ->implode(' - ');
                    }),

                IconColumn::make('status')
                    ->label('نشطة')
                    ->boolean(),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Shifts\ShiftResource::getUrl('edit', ['record' => $record]))
            // ->recordActions([
            //     ViewAction::make(),
            //     EditAction::make(),
            // ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

