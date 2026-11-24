<?php

namespace App\Filament\Concerns;

trait HasPagePermission
{
    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        if (! static::$permissionName) {
            return false;
        }

        return $user->can(static::$permissionName);
    }
}
