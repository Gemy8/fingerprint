<?php

namespace App\Filament\Resources\OfficialHolidays\Tables;

use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficialHolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('اسم الإجازة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('holiday_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                IconColumn::make('is_paid')
                    ->label('مدفوعة')
                    ->boolean(),

                TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(60)
                    ->toggleable(),
            ])
            ->defaultSort('holiday_date', 'desc')
            ->recordUrl(fn ($record): string => OfficialHolidayResource::getUrl('edit', ['record' => $record]))
            ->recordActions([])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
