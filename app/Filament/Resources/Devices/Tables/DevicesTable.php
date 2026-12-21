<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Filament\Pages\DeviceSyncReview;
use App\Filament\Resources\Devices\Pages\ListDevices;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('device_type')
                    ->label('نوع الجهاز')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ip_address')
                    ->label('IP'),

                TextColumn::make('port')
                    ->label('البورت'),

                TextColumn::make('serial_number')
                    ->label('السيريال'),

                TextColumn::make('location')
                    ->label('الموقع'),

                TextColumn::make('model')
                    ->label('الموديل'),

                IconColumn::make('status')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Devices\DeviceResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('syncDevice')
                    ->label('مزامنة الآن')
                    ->icon('heroicon-m-arrow-path')
                    ->color('primary')
                    ->visible(fn (): bool => static::canManageDevices())
                    ->extraAttributes([
                        'class' => 'rb-soft',
                        'onclick' => ListDevices::overlayJs('جاري الاتصال بجهاز البصمة...'),
                    ])
                    ->url(fn ($record): string => DeviceSyncReview::getUrl(['device' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** زر «مزامنة الآن» يظهر فقط لمن يملك devices.manage. */
    protected static function canManageDevices(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('devices.manage');
    }
}
