<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Permissions\Pages\CreatePermission;
use App\Filament\Resources\Permissions\Pages\EditPermission;
use App\Filament\Resources\Permissions\Pages\ListPermissions;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;
use UnitEnum;

class PermissionResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Permission::class;
    protected static ?string $permissionPrefix = 'permissions';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static UnitEnum|string|null $navigationGroup = 'الإدارة';
    protected static ?string $navigationLabel = 'الصلاحيات';
    protected static ?string $modelLabel = 'صلاحية';
    protected static ?string $pluralModelLabel = 'الصلاحيات';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الصلاحية')
                ->icon('heroicon-o-key')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('كود الصلاحية')
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('display_name')
                        ->label('اسم الصلاحية بالعربي')
                        ->required(),
                    TextInput::make('guard_name')
                        ->label('الحماية')
                        ->default('web')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->label('الاسم بالعربي')->searchable(),
                TextColumn::make('name')->label('الكود')->searchable(),
                TextColumn::make('guard_name')->label('الحماية'),
            ])
            ->recordUrl(fn ($record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPermissions::route('/'),
            'create' => CreatePermission::route('/create'),
            'edit' => EditPermission::route('/{record}/edit'),
        ];
    }
}
