<?php

namespace App\Filament\Resources\OfficialHolidays\Schemas;

use App\Filament\Concerns\ResolvesCompanyField;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OfficialHolidayForm
{
    use ResolvesCompanyField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الإجازة الرسمية')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => self::companyOptions())
                            ->default(fn (): ?int => self::defaultCompanyId())
                            ->searchable()
                            ->disabled(fn (): bool => self::shouldLockCompanyField())
                            ->dehydrated()
                            ->required(),

                        TextInput::make('title')
                            ->label('اسم الإجازة')
                            ->required()
                            ->maxLength(255),

                        DatePicker::make('holiday_date')
                            ->label('تاريخ الإجازة')
                            ->default(fn (): ?string => self::defaultHolidayDate())
                            ->required(),

                        Toggle::make('is_paid')
                            ->label('مدفوعة')
                            ->default(true),

                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function defaultCompanyId(): ?int
    {
        $companyId = (int) request()->integer('company_id');

        if ($companyId > 0) {
            return $companyId;
        }

        $user = auth()->user();

        if (! $user || $user->hasRole('super_admin')) {
            return null;
        }

        $companyIds = $user->activeCompanyIds();

        return count($companyIds) === 1 ? (int) $companyIds[0] : null;
    }

    protected static function defaultHolidayDate(): ?string
    {
        $holidayDate = request()->query('holiday_date');

        if (! is_string($holidayDate) || trim($holidayDate) === '') {
            return null;
        }

        return Carbon::parse($holidayDate)->toDateString();
    }
}
