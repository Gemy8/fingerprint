<?php

namespace App\Filament\Resources\Departments\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات القسم')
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

                        TextInput::make('name')
                            ->label('اسم القسم')
                            ->required()
                            ->maxLength(255),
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
