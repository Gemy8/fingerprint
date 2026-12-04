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
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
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

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): HtmlString => new HtmlString('<style>body.payroll-settings-page .fi-section{background:#fff!important;border-radius:14px!important;border:1px solid #e5e7eb!important;border-top:4px solid #6366f1!important;box-shadow:0 1px 6px rgba(15,23,42,.06)!important;overflow:hidden}body.payroll-settings-page .fi-section-header{background:#eef2ff!important;padding:12px 18px!important}body.payroll-settings-page .fi-section-header-heading{color:#312e81!important;font-weight:700!important}body.payroll-settings-page .fi-fo-field-label-content,body.payroll-settings-page .fi-fo-field-wrp label span{color:#1f2937!important}body.payroll-settings-page .fi-input-wrp{border-radius:10px!important;background:#fff!important}body.payroll-settings-page .fi-input,body.payroll-settings-page .fi-select-input{color:#111827!important}body.payroll-settings-page .rb-primary,body.payroll-settings-page .rb-soft,body.payroll-settings-page .rb-cancel,body.payroll-settings-page .rb-danger{border:0!important;outline:none!important;box-shadow:none!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important}body.payroll-settings-page .rb-primary{background:#4338ca!important;color:#fff!important}body.payroll-settings-page .rb-primary:hover{background:#3730a3!important}body.payroll-settings-page .rb-soft{background:#c7d2fe!important;color:#312e81!important}body.payroll-settings-page .rb-soft:hover{background:#a5b4fc!important}body.payroll-settings-page .rb-cancel{background:#fff!important;color:#374151!important}body.payroll-settings-page .rb-cancel:hover{background:#f3f4f6!important}body.payroll-settings-page .rb-danger{background:#fee2e2!important;color:#991b1b!important}body.payroll-settings-page .rb-danger:hover{background:#fecaca!important}body.payroll-settings-page .fi-form-actions,body.payroll-settings-page .fi-ac{gap:8px!important}</style>'),
            scopes: static::class,
        );
    }

    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'payroll-settings-page'];
    }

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

