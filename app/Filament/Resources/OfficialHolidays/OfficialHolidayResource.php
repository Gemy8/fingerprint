<?php

namespace App\Filament\Resources\OfficialHolidays;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\OfficialHolidays\Pages\CreateOfficialHoliday;
use App\Filament\Resources\OfficialHolidays\Pages\EditOfficialHoliday;
use App\Filament\Resources\OfficialHolidays\Pages\ListOfficialHolidays;
use App\Filament\Resources\OfficialHolidays\Schemas\OfficialHolidayForm;
use App\Filament\Resources\OfficialHolidays\Tables\OfficialHolidaysTable;
use App\Models\OfficialHoliday;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OfficialHolidayResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = OfficialHoliday::class;
    protected static ?string $permissionPrefix = 'official_holidays';
    protected static ?int $navigationSort = 5;


    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static UnitEnum|string|null $navigationGroup = 'التهيئة';
    protected static ?string $navigationLabel = 'الإجازات الرسمية';
    protected static ?string $modelLabel = 'إجازة رسمية';
    protected static ?string $pluralModelLabel = 'الإجازات الرسمية';
    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('company');
    }

    public static function form(Schema $schema): Schema
    {
        return OfficialHolidayForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfficialHolidaysTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficialHolidays::route('/'),
            'create' => CreateOfficialHoliday::route('/create'),
            'edit' => EditOfficialHoliday::route('/{record}/edit'),
        ];
    }
}
