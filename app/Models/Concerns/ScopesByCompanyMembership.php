<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait ScopesByCompanyMembership
{
    protected static function bootScopesByCompanyMembership(): void
    {
        static::addGlobalScope('company_membership', function (Builder $query): void {
            if (app()->runningInConsole()) {
                return;
            }

            $user = Auth::user();
            if (! $user) {
                return;
            }

            if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return;
            }

            $companyQuery = DB::table('company_user')
                ->join('companies', 'companies.id', '=', 'company_user.company_id')
                ->where('company_user.user_id', $user->id)
                ->where('company_user.is_active', true)
                ->where('companies.status', true);
            // Expired subscriptions (after the grace days) lose access to their data.
            \App\Models\Company::whereSubscriptionValid($companyQuery);
            $companyIds = $companyQuery->pluck('company_user.company_id')->all();

            if (empty($companyIds)) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn($query->getModel()->getTable() . '.company_id', $companyIds);
        });
    }
}
