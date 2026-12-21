<?php

namespace App\Filament\Resources\Locations;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Resources\Locations\Schemas\LocationForm;
use App\Filament\Resources\Locations\Tables\LocationsTable;
use App\Models\Location;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class LocationResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Location::class;

    protected static ?string $permissionPrefix = 'locations';

    // 61 keeps this resource directly under حسابات الموظفين (60) in التهيئة.
    protected static ?int $navigationSort = 61;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static UnitEnum|string|null $navigationGroup = 'التهيئة';

    protected static ?string $navigationLabel = 'مواقع البصمة';

    protected static ?string $modelLabel = 'موقع بصمة';

    protected static ?string $pluralModelLabel = 'مواقع البصمة';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return LocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LocationsTable::configure($table);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->withCount('employees');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
            'create' => CreateLocation::route('/create'),
            'edit' => EditLocation::route('/{record}/edit'),
        ];
    }
}
