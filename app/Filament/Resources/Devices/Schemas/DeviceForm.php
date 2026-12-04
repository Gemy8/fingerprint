<?php

namespace App\Filament\Resources\Devices\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الجهاز')
                    ->columns(2)
                    ->columnSpanFull()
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

                    TextInput::make('device_type')
                        ->label('نوع الجهاز')
                        ->required(),

                    TextInput::make('serial_number')
                        ->label('السيريال'),

                    TextInput::make('ip_address')
                        ->label('IP')
                        ->ip()
                        ->required(),

                    TextInput::make('port')
                        ->label('البورت')
                        ->numeric()
                        ->default(4370),

                    TextInput::make('location')
                        ->label('الموقع'),

                    TextInput::make('model')
                        ->label('الموديل'),

                    Toggle::make('status')
                        ->label('نشط')
                        ->default(true),
                    ]),
            ])
            ->columns(2);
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

