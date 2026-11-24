<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

trait HasResourcePermissions
{
    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return static::allows('view') || static::allows('manage');
    }

    public static function canView(Model $record): bool
    {
        return static::allows('view') || static::allows('manage');
    }

    public static function canCreate(): bool
    {
        return static::allows('manage');
    }

    public static function canEdit(Model $record): bool
    {
        return static::allows('manage');
    }

    public static function canDelete(Model $record): bool
    {
        return static::allows('manage');
    }

    public static function canDeleteAny(): bool
    {
        return static::allows('manage');
    }

    protected static function allows(string $ability): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        $prefix = static::$permissionPrefix;
        if (! $prefix) {
            return false;
        }

        return $user->can($prefix . '.' . $ability);
    }
}
