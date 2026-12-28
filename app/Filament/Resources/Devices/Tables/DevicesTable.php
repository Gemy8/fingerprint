<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Services\DeviceSyncRunner;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // الصفحة بتتحدث لوحدها عشان نتيجة المزامنة الخلفية تظهر من غير ما يعمل تحديث.
            ->poll('5s')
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

                TextColumn::make('last_sync_at')
                    ->label('آخر مزامنة')
                    ->state(fn ($record): string => DeviceSyncRunner::lastRunText($record)),

                TextColumn::make('last_sync_state')
                    ->label('الحالة')
                    ->badge()
                    ->state(fn ($record): string => DeviceSyncRunner::statusLabel(DeviceSyncRunner::statusFor($record)['status']))
                    ->color(fn ($record): string => DeviceSyncRunner::statusColor(DeviceSyncRunner::statusFor($record)['status'])),

                TextColumn::make('last_sync_detail')
                    ->label('تفاصيل آخر مزامنة')
                    ->state(fn ($record): string => DeviceSyncRunner::statusFor($record)['message'] ?: '—')
                    ->wrap(),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Devices\DeviceResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('syncDevice')
                    ->label('مزامنة الآن')
                    ->icon('heroicon-m-arrow-path')
                    ->color('primary')
                    ->visible(fn (): bool => static::canManageDevices())
                    ->extraAttributes(['class' => 'rb-soft'])
                    ->action(function ($record): void {
                        // نفس فكرة الزر الجماعي: مفيش اتصال بالجهاز جوه الطلب.
                        $result = app(DeviceSyncRunner::class)->start((int) $record->id);

                        if ($result['started']) {
                            Notification::make()
                                ->title('بدأت مزامنة الجهاز في الخلفية')
                                ->body($result['message'])
                                ->success()
                                ->send();

                            return;
                        }

                        if ($result['busy']) {
                            Notification::make()
                                ->title('فيه مزامنة شغالة بالفعل')
                                ->body($result['message'])
                                ->info()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('المزامنة ما بدأتش')
                            ->body($result['message'])
                            ->danger()
                            ->persistent()
                            ->send();
                    }),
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
