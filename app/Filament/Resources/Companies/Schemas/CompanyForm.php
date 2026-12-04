<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Models\Plan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الشركة')
                    ->icon('heroicon-o-building-office-2')
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم الشركة')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state) ?: Str::random(8))),

                        Hidden::make('slug'),

                        TextInput::make('email')
                            ->email()
                            ->label('البريد الإلكتروني'),

                        TextInput::make('phone')
                            ->label('رقم الهاتف'),

                        TextInput::make('address')
                            ->label('العنوان'),

                        DatePicker::make('subscription_end')
                            ->label('نهاية الاشتراك')
                            ->required(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false)
                            ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false),

                        FileUpload::make('logo')
                            ->label('لوجو الشركة')
                            ->image()
                            ->directory('companies/logos')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('بيانات الخطة')
                    ->schema([
                        Select::make('plan_id')
                            ->label('الخطة')
                            ->options(fn () => Plan::query()->pluck('name', 'id'))
                            ->searchable()
                            ->live()
                            ->required(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false),

                        Placeholder::make('plan_price_preview')
                            ->label('سعر الخطة')
                            ->content(fn (callable $get): string => self::planPriceLabel((int) $get('plan_id'))),

                        Placeholder::make('plan_employee_limit_preview')
                            ->label('حد الموظفين')
                            ->content(fn (callable $get): string => self::planEmployeeLimitLabel((int) $get('plan_id'))),

                        Placeholder::make('plan_discount_preview')
                            ->label('الخصم')
                            ->content(fn (callable $get): string => self::planDiscountLabel((int) $get('plan_id'))),
                    ])
                    ->columns(4)
                    ->columnSpanFull()
                    ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false),

                Placeholder::make('subscription_note')
                    ->label('بيانات الاشتراك')
                    ->content('الخطة وتاريخ نهاية الاشتراك يظهران للسوبر أدمن فقط.')
                    ->columnSpanFull()
                    ->visible(fn (): bool => ! (auth()->user()?->hasRole('super_admin') ?? false)),

                Section::make('ملاحظات وحالة الشركة')
                    ->schema([
                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(4)
                            ->columnSpanFull(),

                        Toggle::make('status')
                            ->label('نشطة')
                            ->default(true),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    protected static function planPriceLabel(int $planId): string
    {
        $plan = $planId ? Plan::query()->find($planId) : null;

        return $plan ? number_format((float) $plan->price, 2) . ' EGP' : '-';
    }

    protected static function planDiscountLabel(int $planId): string
    {
        $plan = $planId ? Plan::query()->find($planId) : null;

        return $plan ? number_format((float) $plan->discount, 2) . ' EGP' : '-';
    }

    protected static function planEmployeeLimitLabel(int $planId): string
    {
        $plan = $planId ? Plan::query()->find($planId) : null;

        return $plan ? (string) $plan->employee_limit : '-';
    }
}
