<?php

namespace App\Filament\Resources\Devices;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Devices\Pages\CreateDevice;
use App\Filament\Resources\Devices\Pages\EditDevice;
use App\Filament\Resources\Devices\Pages\ListDevices;
use App\Filament\Resources\Devices\Pages\ViewDevice;
use App\Filament\Resources\Devices\Schemas\DeviceForm;
use App\Filament\Resources\Devices\Schemas\DeviceInfolist;
use App\Filament\Resources\Devices\Tables\DevicesTable;
use App\Models\Device;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class DeviceResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Device::class;
    protected static ?string $permissionPrefix = 'devices';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-tablet';

    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';

    protected static ?string $navigationLabel = 'أجهزة البصمة';

    protected static ?string $modelLabel = 'جهاز بصمة';

    protected static ?string $pluralModelLabel = 'أجهزة البصمة';

    protected static ?string $recordTitleAttribute = 'device_type';

    public static function form(Schema $schema): Schema
    {
        return DeviceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeviceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DevicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
            'create' => CreateDevice::route('/create'),
            'view' => ViewDevice::route('/{record}'),
            'edit' => EditDevice::route('/{record}/edit'),
        ];
    }
}
