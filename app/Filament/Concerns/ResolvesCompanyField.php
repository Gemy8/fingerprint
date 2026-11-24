<?php

namespace App\Filament\Concerns;

use App\Models\Company;

trait ResolvesCompanyField
{
    protected static function companyOptions(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $query = Company::query();

        if (! $user->hasRole('super_admin')) {
            $query->whereIn('id', $user->activeCompanyIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    protected static function defaultCompanyId(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->hasRole('super_admin')) {
            return Company::query()->value('id');
        }

        return $user->activeCompanyIds()[0] ?? null;
    }

    protected static function shouldLockCompanyField(): bool
    {
        $user = auth()->user();

        return $user && ! $user->hasRole('super_admin') && count($user->activeCompanyIds()) === 1;
    }
}
