<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')
                    ->label('الشعار')
                    ->circular(),

                TextColumn::make('name')
                    ->label('اسم الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('البريد الإلكتروني'),

                TextColumn::make('phone')
                    ->label('رقم الهاتف'),

                TextColumn::make('currentSubscription.plan.name')
                    ->label('الخطة')
                    ->placeholder('-'),

                TextColumn::make('employee_limit')
                    ->label('حد الموظفين'),

                TextColumn::make('employees_count')
                    ->label('عدد الموظفين')
                    ->counts('employees'),

                TextColumn::make('subscription_end')
                    ->label('  نهاية الاشتراك')
                    ->date('Y-m-d')
                    ->placeholder('-'),

                IconColumn::make('status')
                    ->label('الحالة')
                    ->boolean(),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Companies\CompanyResource::getUrl('edit', ['record' => $record]))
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
