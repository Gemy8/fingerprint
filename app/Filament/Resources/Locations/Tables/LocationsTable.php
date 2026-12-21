<?php

namespace App\Filament\Resources\Locations\Tables;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Concerns\LocationAssignmentFields;
use App\Models\Location;
use App\Services\LocationAssignmentService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('الموقع')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('radius_meters')
                    ->label('النطاق')
                    ->formatStateUsing(fn ($state): string => (int) $state . ' متر')
                    ->sortable(),

                TextColumn::make('coordinates')
                    ->label('الإحداثيات')
                    ->state(fn ($record): string => $record->hasCoordinates()
                        ? number_format((float) $record->latitude, 5) . ' , ' . number_format((float) $record->longitude, 5)
                        : '—')
                    ->toggleable(),

                TextColumn::make('employees_count')
                    ->label('موظفون مقيدون هنا')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('الحالة')
                    ->placeholder('الكل')
                    ->trueLabel('نشط')
                    ->falseLabel('غير نشط'),

                SelectFilter::make('company_id')
                    ->label('الشركة')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordUrl(fn ($record): string => LocationResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('assignEmployees')
                    ->label('تعيين موظفين')
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->modalHeading(fn (Location $record): string => 'تعيين موظفين — ' . $record->name)
                    ->modalSubmitActionLabel('حفظ')
                    ->modalCancelActionLabel('إلغاء')
                    ->modalWidth('2xl')
                    ->fillForm(fn (Location $record): array => [
                        'employee_ids' => app(LocationAssignmentService::class)->assignedEmployeeIds($record),
                    ])
                    ->schema(fn (Location $record): array => [
                        LocationAssignmentFields::employeeSection((int) $record->company_id),
                    ])
                    ->action(function (Location $record, array $data): void {
                        $result = app(LocationAssignmentService::class)->sync(
                            $record,
                            array_map('intval', (array) ($data['employee_ids'] ?? [])),
                        );

                        Notification::make()
                            ->title('تم حفظ الموظفين المقيدين على الموقع')
                            ->body('تمت إضافة ' . $result['added'] . ' وإزالة ' . $result['removed'] . '.')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
