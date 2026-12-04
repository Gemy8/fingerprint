<?php

namespace App\Filament\Resources\DashboardAnnouncements;

use App\Filament\Resources\DashboardAnnouncements\Pages\CreateDashboardAnnouncement;
use App\Filament\Resources\DashboardAnnouncements\Pages\EditDashboardAnnouncement;
use App\Filament\Resources\DashboardAnnouncements\Pages\ListDashboardAnnouncements;
use App\Models\Company;
use App\Models\DashboardAnnouncement;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DashboardAnnouncementResource extends Resource
{
    protected static ?string $model = DashboardAnnouncement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static UnitEnum|string|null $navigationGroup = 'الإدارة';

    protected static ?string $navigationLabel = 'إعلانات اللوحة';

    protected static ?string $modelLabel = 'إعلان';

    protected static ?string $pluralModelLabel = 'إعلانات اللوحة';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('محتوى الإعلان')
                    ->icon('heroicon-o-megaphone')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('العنوان')
                            ->required()
                            ->maxLength(255),
                        Select::make('color')
                            ->label('اللون')
                            ->options([
                                'blue' => 'أزرق',
                                'green' => 'أخضر',
                                'yellow' => 'أصفر',
                                'red' => 'أحمر',
                            ])
                            ->default('blue')
                            ->required(),
                        Textarea::make('message')
                            ->label('الملاحظات / محتوى الإعلان')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('الظهور والتوقيت')
                    ->icon('heroicon-o-clock')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('scope')
                            ->label('نطاق الظهور')
                            ->options([
                                'all' => 'كل الشركات',
                                'company' => 'شركة واحدة',
                            ])
                            ->default('all')
                            ->live()
                            ->required(),
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn () => Company::query()->withoutGlobalScopes()->pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn (callable $get): bool => $get('scope') === 'company')
                            ->required(fn (callable $get): bool => $get('scope') === 'company'),
                        DateTimePicker::make('starts_at')
                            ->label('يبدأ من')
                            ->seconds(false),
                        DateTimePicker::make('ends_at')
                            ->label('ينتهي في')
                            ->seconds(false),
                        Toggle::make('is_active')
                            ->label('مفعّل')
                            ->default(false),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('العنوان')
                    ->searchable(),
                TextColumn::make('scope')
                    ->label('النطاق')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'company' ? 'شركة واحدة' : 'كل الشركات'),
                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->placeholder('كل الشركات'),
                TextColumn::make('color')
                    ->label('اللون')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'green' => 'أخضر',
                        'yellow' => 'أصفر',
                        'red' => 'أحمر',
                        default => 'أزرق',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'green' => 'success',
                        'yellow' => 'warning',
                        'red' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('starts_at')
                    ->label('يبدأ من')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('-'),
                TextColumn::make('ends_at')
                    ->label('ينتهي في')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label('مفعّل')
                    ->boolean(),
            ])
            ->recordUrl(fn (DashboardAnnouncement $record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDashboardAnnouncements::route('/'),
            'create' => CreateDashboardAnnouncement::route('/create'),
            'edit' => EditDashboardAnnouncement::route('/{record}/edit'),
        ];
    }
}
