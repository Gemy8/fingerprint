<?php

namespace App\Filament\Resources\EmployeeLoans;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\EmployeeLoans\Pages\CreateEmployeeLoan;
use App\Filament\Resources\EmployeeLoans\Pages\EditEmployeeLoan;
use App\Filament\Resources\EmployeeLoans\Pages\ListEmployeeLoans;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeLoanResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = EmployeeLoan::class;
    protected static ?string $permissionPrefix = 'loans';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';
    protected static ?string $navigationLabel = 'سلف الموظفين';
    protected static ?string $modelLabel = 'سلفة موظف';
    protected static ?string $pluralModelLabel = 'سلف الموظفين';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات السلفة')
                ->columns(2)
                ->schema([
                Select::make('company_id')
                    ->label('الشركة')
                    ->options(fn () => Company::query()->pluck('name', 'id'))
                    ->live()
                    ->default(fn (): ?int => self::defaultCompanyId())
                    ->disabled(fn (): bool => ! self::shouldShowCompanySelect())
                    ->dehydrated()
                    ->required(),

                Select::make('employee_id')
                    ->label('الموظف')
                    ->options(fn ($get) => Employee::query()
                        ->when($get('company_id'), fn ($q, $id) => $q->where('company_id', $id))
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('amount')
                    ->label('مبلغ السلفة')
                    ->numeric()
                    ->required()
                    ->live(),

                TextInput::make('installment_months')
                    ->label('عدد شهور التقسيط')
                    ->numeric()
                    ->required()
                    ->live(),

                TextInput::make('monthly_installment')
                    ->label('القسط الشهري')
                    ->numeric()
                    ->default(0)
                    ->helperText('يمكن تركه وسيتم حسابه تلقائيًا من المبلغ/الشهور'),

                DatePicker::make('start_date')
                    ->label('تاريخ بداية الخصم')
                    ->required(),

                Toggle::make('is_active')
                    ->label('الحالة')
                    ->default(true),

                TextInput::make('notes')
                    ->label('ملاحظات'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.employee_code')->label('الكود'),
                TextColumn::make('employee.name')->label('الموظف'),
                TextColumn::make('amount')->label('مبلغ السلفة')->money('EGP'),
                TextColumn::make('installment_months')->label('الشهور'),
                TextColumn::make('monthly_installment')->label('القسط الشهري')->money('EGP'),
                TextColumn::make('start_date')->label('بداية الخصم')->date(),
                TextColumn::make('is_active')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'نشط' : 'غير نشط')
                    ->icon(fn (bool $state): string => $state ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
            ])
            ->recordUrl(fn ($record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeLoans::route('/'),
            'create' => CreateEmployeeLoan::route('/create'),
            'edit' => EditEmployeeLoan::route('/{record}/edit'),
        ];
    }

    protected static function shouldShowCompanySelect(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return true;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return count($user->activeCompanyIds()) !== 1;
    }

    protected static function defaultCompanyId(): ?int
    {
        $user = auth()->user();

        if (! $user || $user->hasRole('super_admin')) {
            return null;
        }

        $companyIds = $user->activeCompanyIds();

        return count($companyIds) === 1 ? (int) $companyIds[0] : null;
    }
}

