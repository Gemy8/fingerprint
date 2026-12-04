<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Role::class;
    protected static ?string $permissionPrefix = 'roles';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static UnitEnum|string|null $navigationGroup = 'الإدارة';
    protected static ?string $navigationLabel = 'الأدوار';
    protected static ?string $modelLabel = 'دور';
    protected static ?string $pluralModelLabel = 'الأدوار';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الدور')
                ->icon('heroicon-o-shield-check')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->label('اسم الدور')->required()->unique(ignoreRecord: true),
                    TextInput::make('guard_name')
                        ->label('الحماية')
                        ->default('web')->required(),
                ]),
            Section::make('الصلاحيات')
                ->icon('heroicon-o-key')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('permissions')
                        ->hiddenLabel()
                        ->options(fn () => Permission::query()
                            ->get()
                            ->mapWithKeys(fn (Permission $permission) => [
                                $permission->name => ($permission->display_name ?: $permission->name),
                            ])
                            ->all())
                        ->columns(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
            TextColumn::make('name')->label('الدور')->searchable(),
            TextColumn::make('guard_name')->label('الحماية'),
            TextColumn::make('permissions_count')->label('عدد الصلاحيات')->counts('permissions'),
            ])
            ->recordUrl(fn ($record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
