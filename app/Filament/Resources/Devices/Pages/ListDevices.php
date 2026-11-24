<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Devices\DeviceResource;
use App\Models\Device;
use App\Services\DeviceAttendanceSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncAllActive')
                ->label('مزامنة كل الأجهزة النشطة')
                ->icon('heroicon-m-arrow-path')
                ->color('primary')
                ->action(function (): void {
                    $devices = Device::query()->where('status', true)->get();
                    $imported = 0;
                    $days = 0;
                    $failed = 0;

                    foreach ($devices as $device) {
                        $result = app(DeviceAttendanceSyncService::class)->syncDevice($device);
                        if ($result['ok']) {
                            $imported += (int) $result['imported'];
                            $days += (int) $result['days'];
                        } else {
                            $failed++;
                        }
                    }

                    Notification::make()
                        ->title('تمت المزامنة الجماعية')
                        ->body('تم استيراد ' . $imported . ' بصمة ومعالجة ' . $days . ' يوم. الأجهزة الفاشلة: ' . $failed)
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
