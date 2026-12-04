<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الوردية')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->relationship('company', 'name')
                            ->searchable()
                            ->preload()
                            ->default(fn (): ?int => self::defaultCompanyId())
                            ->disabled(fn (): bool => ! self::shouldShowCompanySelect())
                            ->dehydrated()
                            ->required(),

                        TextInput::make('name')
                            ->label('اسم الوردية')
                            ->required(),

                        TimePicker::make('start_time')
                            ->label('بداية الوردية')
                            ->seconds(false)
                            ->required(),

                        TimePicker::make('end_time')
                            ->label('نهاية الوردية')
                            ->seconds(false)
                            ->required(),

                        TextInput::make('break_time')
                            ->label('الراحة الغير مدفوعة بالدقائق')
                            ->numeric()
                            ->default(0)
                            ->helperText('اتركها 0 اذا كانت مدفوعة الاجر'),

                        TextInput::make('late_after')
                            ->label('سماح التأخير بالدقائق')
                            ->numeric()
                            ->default(15),

                        TextInput::make('overtime_max_hours')
                            ->label('حد الإضافي اليومي')
                            ->numeric()
                            ->default(4),

                        Select::make('overtime_policy')
                            ->label('سياسة الإضافي')
                            ->options([
                                'approval' => 'بموافقة',
                                'auto' => 'تلقائي',
                            ])
                            ->default('approval')
                            ->required(),

                        ColorPicker::make('color')
                            ->label('لون الوردية')
                            ->default('#1a2744'),

                        Toggle::make('is_default')
                            ->label('وردية افتراضية'),

                        Toggle::make('status')
                            ->label('نشطة')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('أيام العمل')
                    ->schema([
                        CheckboxList::make('working_days')
                            ->hiddenLabel()
                            ->options([
                                'saturday' => 'السبت',
                                'sunday' => 'الأحد',
                                'monday' => 'الاثنين',
                                'tuesday' => 'الثلاثاء',
                                'wednesday' => 'الأربعاء',
                                'thursday' => 'الخميس',
                                'friday' => 'الجمعة',
                            ])
                            ->columns(4)
                            ->default(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday']),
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
