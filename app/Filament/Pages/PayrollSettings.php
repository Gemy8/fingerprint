<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Company;
use App\Models\PayrollSetting;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class PayrollSettings extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPagePermission;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static UnitEnum|string|null $navigationGroup = 'التهيئة';
    protected static ?string $navigationLabel = 'إعداد المرتبات';
    protected static ?string $title = 'إعداد المرتبات';
    protected string $view = 'filament.pages.payroll-settings';

    protected static ?string $permissionName = 'payroll_settings.manage';

    public ?array $data = [];

    public function mount(): void
    {
        $companyId = self::defaultCompanyId();
        $settings = $companyId ? PayrollSetting::forCompany((int) $companyId) : null;

        $this->form->fill([
            'company_id' => $companyId,
            ...($settings?->only([
                'ot_rounding',
                'ot_grace_after_shift',
                'delay_policy',
                'delay_multiplier',
                'early_leave_enabled',
                'early_leave_grace_minutes',
                'early_leave_multiplier',
                'work_days_per_month',
                'auto_detect_shift',
                'auto_detect_tolerance',
                'pre_shift_punch_window_minutes',
            ]) ?? PayrollSetting::defaults()),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('الشركة')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => self::companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => self::shouldLockCompanyField())
                            ->dehydrated()
                            ->live()
                            ->afterStateUpdated(fn ($state) => $this->loadCompanySettings((int) $state))
                            ->required(),
                    ]),

                Section::make('الساعات الإضافية')
                    ->schema([
                        Select::make('ot_rounding')
                            ->label('طريقة حساب الساعات الإضافية')
                            ->options([
                                'none' => 'عدم احتساب ساعات إضافية',
                                'floor' => 'ساعة كاملة فقط - الكسر لا يحسب',
                                'round' => 'تقريب لأقرب ربع ساعة',
                                'exact' => 'الوقت الفعلي بالدقيقة',
                            ])
                            ->required(),

                        TextInput::make('ot_grace_after_shift')
                            ->label('مهلة بعد نهاية الوردية قبل احتساب الإضافي بالدقائق')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(120)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('خصم التأخير')
                    ->schema([
                        Select::make('delay_policy')
                            ->label('طريقة خصم التأخير')
                            ->options([
                                'exact' => 'خصم الدقائق الفعلية بالضبط',
                                'hour_block' => 'خصم ساعة كاملة عن كل جزء من ساعة',
                                'multiplier' => 'خصم الدقائق × معامل تضخيم',
                            ])
                            ->live()
                            ->required(),

                        TextInput::make('delay_multiplier')
                            ->label('معامل خصم التأخير')
                            ->numeric()
                            ->step('0.5')
                            ->minValue(1)
                            ->disabled(fn ($get): bool => $get('delay_policy') !== 'multiplier')
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('الخروج المبكر')
                    ->schema([
                        Toggle::make('early_leave_enabled')
                            ->label('احتساب الخروج المبكر')
                            ->helperText('لو تم تعطيلها لن يتم تسجيل الخروج المبكر كخصم.')
                            ->live(),

                        TextInput::make('early_leave_grace_minutes')
                            ->label('الوقت المسموح به بالدقائق')
                            ->helperText('دقائق سماح كحد إعفاء فقط. إذا تجاوزها الموظف يُحسب الخروج المبكر من لحظة الخروج الفعلية.')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(240)
                            ->required(),

                        TextInput::make('early_leave_multiplier')
                            ->label('معامل الخروج المبكر')
                            ->helperText('يتم ضرب خصم الخروج المبكر في هذا المعامل.')
                            ->numeric()
                            ->step('0.1')
                            ->minValue(1)
                            ->disabled(fn ($get): bool => ! $get('early_leave_enabled'))
                            ->required(),
                    ])
                    ->columns(3),

                Section::make('فترة الراتب')
                    ->schema([
                        TextInput::make('work_days_per_month')
                            ->label('أيام العمل القياسية في الشهر')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(31)
                            ->required(),
                    ]),

                Section::make('التعرف التلقائي على الوردية')
                    ->schema([
                        Toggle::make('auto_detect_shift')
                            ->label('تفعيل التبديل التلقائي بين الورديات من البصمة'),

                        TextInput::make('auto_detect_tolerance')
                            ->label('هامش المطابقة بالدقائق')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(360)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('سماح البصمة المبكرة')
                    ->schema([
                        TextInput::make('pre_shift_punch_window_minutes')
                            ->label('السماح قبل بداية الوردية بالدقائق')
                            ->helperText('إذا بصم الموظف قبل بداية الوردية داخل هذه المدة، سيُحسب على الوردية نفسها.')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(240)
                            ->required(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $companyId = (int) Company::query()->findOrFail((int) ($data['company_id'] ?? 0))->id;
        unset($data['company_id']);

        PayrollSetting::updateOrCreate(['company_id' => $companyId], $data);

        Notification::make()
            ->title('تم حفظ إعدادات المرتبات')
            ->success()
            ->send();
    }

    private function loadCompanySettings(int $companyId): void
    {
        if (! $companyId) {
            return;
        }

        $companyId = (int) Company::query()->findOrFail($companyId)->id;

        $this->form->fill([
            'company_id' => $companyId,
            ...PayrollSetting::forCompany($companyId)->only([
                'ot_rounding',
                'ot_grace_after_shift',
                'delay_policy',
                'delay_multiplier',
                'early_leave_enabled',
                'early_leave_grace_minutes',
                'early_leave_multiplier',
                'work_days_per_month',
                'auto_detect_shift',
                'auto_detect_tolerance',
                'pre_shift_punch_window_minutes',
            ]),
        ]);
    }
}
