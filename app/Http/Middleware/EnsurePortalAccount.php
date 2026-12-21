<?php

namespace App\Http\Middleware;

use App\Models\EmployeeAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('employee')->user();

        if (! $account instanceof EmployeeAccount) {
            return redirect()->route('portal.login');
        }

        if (! $account->is_active) {
            Auth::guard('employee')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('portal.login')
                ->withErrors(['username' => 'تم إيقاف حسابك، برجاء مراجعة الإدارة.']);
        }

        $allowedWhileChangingPassword = $request->routeIs(
            'portal.password',
            'portal.password.update',
            'portal.logout',
        );

        if ($account->must_change_password && ! $allowedWhileChangingPassword) {
            return redirect()->route('portal.password');
        }

        return $next($request);
    }
}
