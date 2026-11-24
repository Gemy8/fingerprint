<?php

namespace App\Filament\Resources\LeaveRequests\Schemas;

use App\Models\Company;
use App\Models\Employee;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaveRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الطلب')
                ->schema([
                    Select::make('company_id')
                        ->label('الشركة')
                        ->options(fn () => Company::query()->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->default(fn (): ?int => self::defaultCompanyId())
                        ->disabled(fn (): bool => ! self::shouldShowCompanySelect())
                        ->dehydrated()
                        ->required(),

                    Select::make('employee_id')
                        ->label('الموظف')
                        ->options(fn ($get) => Employee::query()
                            ->when($get('company_id'), fn ($q, $companyId) => $q->where('company_id', $companyId))
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('leave_type')
                        ->label('نوع الإجازة / الإذن')
                        ->options([
                            'annual' => 'سنوية',
                            'casual' => 'عارضة',
                            'sick' => 'مرضي',
                            'bereavement' => 'منحة وفاة',
                            'marriage' => 'منحة زواج',
                            'mission' => 'مأمورية',
                            'permission' => 'إذن',
                        ])
                        ->live()
                        ->required(),

                    Toggle::make('is_paid')
                        ->label('مدفوعة الأجر')
                        ->default(true),

                    Select::make('status')
                        ->label('الحالة')
                        ->options([
                            'pending' => 'قيد المراجعة',
                            'approved' => 'معتمدة',
                            'rejected' => 'مرفوضة',
                            'cancelled' => 'ملغية',
                        ])
                        ->default('pending')
                        ->required(),
                ])
                ->columns(2),

            Section::make('الفترة')
                ->schema([
                    DatePicker::make('start_date')
                        ->label('من تاريخ')
                        ->required(),

                    DatePicker::make('end_date')
                        ->label('إلى تاريخ')
                        ->required()
                        ->afterOrEqual('start_date'),

                    TimePicker::make('start_time')
                        ->label('من وقت')
                        ->seconds(false)
                        ->visible(fn ($get): bool => $get('leave_type') === 'permission'),

                    TimePicker::make('end_time')
                        ->label('إلى وقت')
                        ->seconds(false)
                        ->visible(fn ($get): bool => $get('leave_type') === 'permission'),

                    TextInput::make('days_count')
                        ->label('عدد الأيام')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),

                    TextInput::make('minutes_count')
                        ->label('عدد الدقائق (للإذن)')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->visible(fn ($get): bool => $get('leave_type') === 'permission'),
                ])
                ->columns(3),

            Section::make('تفاصيل')
                ->schema([
                    Textarea::make('reason')
                        ->label('سبب الطلب')
                        ->rows(3),
                    Textarea::make('review_note')
                        ->label('ملاحظة المراجعة')
                        ->rows(3),
                ]),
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
}
