<?php

namespace App\Filament\Resources\PayrollAdjustments;

use App\Filament\Concerns\HasResourcePermissions;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollAdjustment;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use UnitEnum;

class PayrollAdjustmentResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = PayrollAdjustment::class;
    protected static ?string $permissionPrefix = 'adjustments';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';
    protected static ?string $navigationLabel = 'المكافآت والخصومات';
    protected static ?string $modelLabel = 'مكافأة أو خصم';
    protected static ?string $pluralModelLabel = 'المكافآت والخصومات';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات المكافأة / الخصم')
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

                Select::make('type')
                    ->label('النوع')
                    ->options([
                        'monthly_bonus' => 'مكافأة شهرية',
                        'admin_deduction' => 'خصم إداري',
                        'cl_deduction' => 'خصم CL',
                    ])
                    ->live()
                    ->required(),

                Toggle::make('is_paid_bonus')
                    ->label('مكافأة مدفوعة')
                    ->default(false)
                    ->helperText('عند تفعيلها لن يتم حساب المكافأة ضمن المرتبات.')
                    ->visible(fn (callable $get): bool => blank($get('type')) || $get('type') === 'monthly_bonus'),

                TextInput::make('amount')
                    ->numeric()
                    ->required()
                    ->prefix('EGP')
                    ->label('المبلغ'),

                DatePicker::make('effective_from')
                    ->required()
                    ->label('تاريخ السريان'),

                DatePicker::make('effective_to')
                    ->label('تاريخ الانتهاء'),

                Toggle::make('is_active')
                    ->default(true)
                    ->label('الحالة'),

                TextInput::make('notes')->label('ملاحظات'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.employee_code')->label('الكود'),
                TextColumn::make('employee.name')->label('الموظف')->searchable(),
                TextColumn::make('type')
                    ->label('النوع')
                    ->formatStateUsing(fn (string $state, PayrollAdjustment $record): string => match ($state) {
                        'monthly_bonus' => $record->is_paid_bonus ? 'مكافأة مدفوعة' : 'مكافأة شهرية',
                        'admin_deduction' => 'خصم إداري',
                        'cl_deduction' => 'خصم CL',
                        default => $state,
                    }),
                TextColumn::make('amount')->label('القيمة')->money('EGP'),
                TextColumn::make('effective_from')->label('من')->date(),
                TextColumn::make('effective_to')->label('إلى')->date()->placeholder('مستمر'),
                TextColumn::make('is_active')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'نشط' : 'غير نشط')
                    ->icon(fn (bool $state): string => $state ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
            ])
            ->recordUrl(fn ($record): string => static::getUrl('edit', ['record' => $record]))
            ->recordActions([
                DeleteAction::make()->extraAttributes(['class' => 'rb-danger']),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\PayrollAdjustments\Pages\ListPayrollAdjustments::route('/'),
            'create' => \App\Filament\Resources\PayrollAdjustments\Pages\CreatePayrollAdjustment::route('/create'),
            'edit' => \App\Filament\Resources\PayrollAdjustments\Pages\EditPayrollAdjustment::route('/{record}/edit'),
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
