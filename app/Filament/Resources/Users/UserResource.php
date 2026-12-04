<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Company;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use UnitEnum;

class UserResource extends Resource
{
    use HasResourcePermissions;
    protected static ?string $model = User::class;

    protected static ?string $permissionPrefix = 'users';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static UnitEnum|string|null $navigationGroup = 'الإدارة';

    protected static ?string $navigationLabel = 'المستخدمون';

    protected static ?string $modelLabel = 'مستخدم';

    protected static ?string $pluralModelLabel = 'المستخدمون';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'roles', 'companies']);
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        $companyIds = $user->activeCompanyIds();

        if ($companyIds === []) {
            return $query->whereKey($user->id);
        }

        return $query
            ->where(function (Builder $builder) use ($companyIds, $user): void {
                $builder
                    ->whereIn('company_id', $companyIds)
                    ->orWhereHas('companies', fn (Builder $companiesQuery) => $companiesQuery->whereIn('companies.id', $companyIds))
                    ->orWhere('users.id', $user->id);
            })
            ->distinct();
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
        return $schema->components([
            Section::make('بيانات المستخدم')
                ->icon('heroicon-o-user')
                ->columns(2)
                ->schema([
                TextInput::make('name')
                    ->label('الاسم')
                    ->required(),
                TextInput::make('email')
                    ->label('البريد الإلكتروني')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('كلمة المرور')
                    ->password()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Select::make('company_id')
                    ->label('الشركة')
                    ->options(fn () => Company::query()->pluck('name', 'id'))
                    ->searchable(),
                Toggle::make('status')
                    ->label('نشط')
                    ->default(true)
                    ->disabled(fn (?User $record): bool => $record?->id === auth()->id()),
                ]),
            Section::make('الشركات والأدوار')
                ->icon('heroicon-o-building-office')
                ->columns(2)
                ->schema([
                CheckboxList::make('companies')
                    ->label('الشركات التابعة')
                    ->relationship('companies', 'name')
                    ->columns(2),
                CheckboxList::make('roles')
                    ->label('الأدوار')
                    ->options(fn () => Role::query()->pluck('name', 'name'))
                    ->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable(),
                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->placeholder('-'),
                TextColumn::make('companies_count')
                    ->label('عدد الشركات')
                    ->counts('companies'),
                TextColumn::make('roles.name')
                    ->label('الأدوار')
                    ->badge()
                    ->separator(', ')
                    ->weight(FontWeight::Medium),
                IconColumn::make('status')
                    ->label('نشط')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
            ])
            ->recordUrl(fn (User $record): ?string => static::canEdit($record) ? static::getUrl('edit', ['record' => $record]) : null)
            ->recordActions([
                Action::make('deactivate')
                    ->label('إلغاء المستخدم')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => static::canToggleStatus($record) && (bool) $record->status && $record->id !== auth()->id())
                    ->action(fn (User $record) => $record->update(['status' => false])),
                Action::make('activate')
                    ->label('تفعيل المستخدم')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => static::canToggleStatus($record) && ! (bool) $record->status)
                    ->action(fn (User $record) => $record->update(['status' => true])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    protected static function canToggleStatus(User $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (! $user->can('users.manage')) {
            return false;
        }

        $companyIds = $user->activeCompanyIds();

        if ($companyIds === []) {
            return false;
        }

        return ($record->company_id && in_array((int) $record->company_id, $companyIds, true))
            || $record->companies()->whereIn('companies.id', $companyIds)->exists();
    }
}

