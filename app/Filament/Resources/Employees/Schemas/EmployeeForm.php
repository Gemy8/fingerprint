<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Filament\Concerns\LocationAssignmentFields;
use App\Models\Employee;
use App\Models\Shift;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Grid::make(1)
                            ->schema([
                                Section::make('بيانات الموظف')
                                    ->schema([
                                        Select::make('company_id')
                                            ->relationship('company', 'name')
                                            ->label('الشركة')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->default(fn (): ?int => self::defaultCompanyId())
                                            ->disabled(fn (): bool => ! self::shouldShowCompanySelect())
                                            ->dehydrated()
                                            ->required(),

                                        TextInput::make('name')
                                            ->label('اسم الموظف')
                                            ->required()
                                            ->rules(fn (callable $get, $record): array => [
                                                Rule::unique('employees', 'name')
                                                    ->where('company_id', $get('company_id'))
                                                    ->ignore($record?->id),
                                            ])
                                            ->maxLength(255),

                                        TextInput::make('employee_code')
                                            ->label('كود الموظف')
                                            ->required()
                                            ->rules(fn (callable $get, $record): array => [
                                                Rule::unique('employees', 'employee_code')
                                                    ->where('company_id', $get('company_id'))
                                                    ->ignore($record?->id),
                                            ])
                                            ->maxLength(255),

                                        TextInput::make('biometric_code')
                                            ->label('كود البصمة')
                                            ->rules(fn (callable $get, $record): array => [
                                                Rule::unique('employees', 'biometric_code')
                                                    ->where('company_id', $get('company_id'))
                                                    ->ignore($record?->id),
                                            ])
                                            ->maxLength(255),

                                        Select::make('department_id')
                                            ->relationship('department', 'name')
                                            ->label('القسم')
                                            ->searchable()
                                            ->preload(),

                                        Select::make('shift_id')
                                            ->relationship('shift', 'name')
                                            ->label('الوردية الأساسية / الاحتياطية')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (callable $get, callable $set, $state): void {
                                                if ($get('shift_assignment_mode') === 'uniform') {
                                                    $set('uniform_shift_id', $state);
                                                }
                                            })
                                            ->required(),

                                        Select::make('shift_ids')
                                            ->label('الورديات الإضافية')
                                            ->multiple()
                                            ->searchable()
                                            ->preload()
                                            ->options(fn (callable $get) => Shift::query()
                                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                                ->pluck('name', 'id'))
                                            ->default(fn (?Employee $record): array => $record
                                                ? $record->shifts()
                                                    ->pluck('shifts.id')
                                                    ->reject(fn ($id) => (int) $id === (int) $record->shift_id)
                                                    ->values()
                                                    ->all()
                                                : [])
                                            ->visible(fn (callable $get): bool => $get('shift_assignment_mode') === 'legacy')
                                            ->helperText('يمكن اختيار أكثر من وردية إضافية للموظف.'),

                                        TextInput::make('phone')
                                            ->label('رقم الهاتف')
                                            ->tel()
                                            ->maxLength(255),

                                        TextInput::make('email')
                                            ->label('البريد الإلكتروني')
                                            ->email()
                                            ->maxLength(255),

                                        DatePicker::make('hire_date')
                                            ->label('تاريخ التعيين'),

                                        FileUpload::make('photo')
                                            ->label('صورة الموظف')
                                            ->image()
                                            ->directory('employees')
                                            ->imageEditor(),

                                        Toggle::make('status')
                                            ->label('نشط')
                                            ->default(true),
                                    ])
                                    ->columns(2),

                                Section::make('بيانات المرتب')
                                    ->schema([
                                        TextInput::make('salary')
                                            ->label('الراتب الأساسي')
                                            ->numeric()
                                            ->prefix('EGP')
                                            ->default(0),
                                        TextInput::make('overtime_hour_rate')
                                            ->label('سعر ساعة الإضافي')
                                            ->numeric()
                                            ->prefix('EGP')
                                            ->default(0),
                                        TextInput::make('insurance_deduction')
                                            ->label('التأمينات الاجتماعية')
                                            ->numeric()
                                            ->prefix('EGP')
                                            ->default(0),
                                    ])
                                    ->columns(3),

                                Section::make('رصيد الإجازات')
                                    ->schema([
                                        TextInput::make('annual_leave_days')
                                            ->label('رصيد السنوي')
                                            ->numeric()
                                            ->default(21)
                                            ->minValue(0),
                                        TextInput::make('casual_leave_days')
                                            ->label('رصيد العارض')
                                            ->numeric()
                                            ->default(7)
                                            ->minValue(0),
                                        TextInput::make('sick_leave_days')
                                            ->label('رصيد المرضي')
                                            ->numeric()
                                            ->default(30)
                                            ->minValue(0),
                                    ])
                                    ->columns(3),
                            ]),

                        Section::make('جدول ورديات الموظف')
                            ->description('حدّد وردية واحدة لكل الأيام، أو وزّع ورديات مختلفة على أيام الأسبوع. لا يؤثر ذلك على إعدادات الورديات نفسها.')
                            ->schema([
                                Radio::make('shift_assignment_mode')
                                    ->label('طريقة التعيين')
                                    ->options([
                                        'uniform' => 'وردية واحدة لكل الأيام',
                                        'weekly' => 'ورديات حسب أيام الأسبوع',
                                        'dated' => 'ورديات بالتواريخ',
                                        'legacy' => 'استخدام التعيين الحالي دون تغيير',
                                    ])
                                    ->default('uniform')
                                    ->live()
                                    ->required(),

                                Select::make('uniform_shift_id')
                                    ->label('الوردية لجميع الأيام')
                                    ->options(fn (callable $get) => self::shiftOptions($get('company_id')))
                                    ->searchable()
                                    ->preload()
                                    ->default(fn (callable $get) => $get('shift_id'))
                                    ->required(fn (callable $get): bool => $get('shift_assignment_mode') === 'uniform')
                                    ->visible(fn (callable $get): bool => $get('shift_assignment_mode') === 'uniform'),

                                Repeater::make('weekly_shift_schedule')
                                    ->label('توزيع الورديات')
                                    ->schema([
                                        Select::make('shift_id')
                                            ->label('الوردية')
                                            ->options(fn (callable $get) => self::shiftOptions($get('../../company_id')))
                                            ->searchable()
                                            ->required(),
                                        CheckboxList::make('days')
                                            ->label('الأيام')
                                            ->options(self::weekDays())
                                            ->columns(4)
                                            ->required(),
                                    ])
                                    ->columns(1)
                                    ->addActionLabel('إضافة وردية لأيام أخرى')
                                    ->defaultItems(0)
                                    ->minItems(fn (callable $get): int => $get('shift_assignment_mode') === 'weekly' ? 1 : 0)
                                    ->visible(fn (callable $get): bool => $get('shift_assignment_mode') === 'weekly')
                                    ->helperText('لا تكرّر اليوم في أكثر من صف؛ أول تعيين لذلك اليوم هو المعتمد.'),

                                Repeater::make('dated_shift_schedule')
                                    ->label('جدول الورديات بالتواريخ')
                                    ->schema([
                                        Select::make('shift_id')
                                            ->label('الوردية')
                                            ->options(fn (callable $get) => self::shiftOptions($get('../../company_id')))
                                            ->searchable()
                                            ->required(),
                                        ViewField::make('dates')
                                            ->label('الأيام المحددة')
                                            ->view('filament.forms.components.multi-date-calendar')
                                            ->default([])
                                            ->required()
                                            ->rules([
                                                fn (callable $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                                    $selectedDates = collect($get('../../dated_shift_schedule') ?? [])
                                                        ->flatMap(fn (array $item) => $item['dates'] ?? []);

                                                    if ($selectedDates->duplicates()->isNotEmpty()) {
                                                        $fail('تم اختيار هذا التاريخ في وردية أخرى. يرجى اختيار تاريخ مختلف.');
                                                    }
                                                },
                                            ])
                                            ->helperText('اختر الأيام من التقويم؛ يبدأ العرض من الشهر الحالي.'),
                                    ])
                                    ->columns(1)
                                    ->addActionLabel('إضافة وردية لأيام أخرى')
                                    ->defaultItems(0)
                                    ->minItems(fn (callable $get): int => $get('shift_assignment_mode') === 'dated' ? 1 : 0)
                                    ->visible(fn (callable $get): bool => $get('shift_assignment_mode') === 'dated')
                                    ->helperText('بعد اختيار الوردية، حدّد التواريخ المطلوبة من التقويم.'),
                            ])
                            ->columns(1),
                    ])
                    ->columnSpanFull(),

                LocationAssignmentFields::locationSection(fn (callable $get): int => (int) $get('company_id')),
            ]);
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

    protected static function shiftOptions(?int $companyId): array
    {
        return Shift::query()
            ->when($companyId, fn ($query, $id) => $query->where('company_id', $id))
            ->where('status', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected static function weekDays(): array
    {
        return [
            'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
            'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس',
            'friday' => 'الجمعة',
        ];
    }
}

