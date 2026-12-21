<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    protected const DEVICE_COOKIE = 'basma_device';

    public function showLogin(Request $request)
    {
        if (Auth::guard('employee')->check()) {
            return redirect()->route('portal.home');
        }

        return response()
            ->view('portal.login', ['username' => (string) old('username')])
            ->withCookie($this->deviceCookie($request));
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'username.required' => 'برجاء إدخال اسم الدخول.',
            'password.required' => 'برجاء إدخال كلمة المرور.',
        ]);

        $deviceToken = $this->deviceToken($request);
        $deviceCookie = $this->deviceCookie($request, $deviceToken);

        $maxAttempts = max(3, (int) config('hr.portal_login_max_attempts', 5));
        $lockoutMinutes = max(1, (int) config('hr.portal_login_lockout_minutes', 15));
        $throttleKey = 'portal-login:' . Str::lower($data['username']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return $this->failed($request, $deviceCookie, 'تم إيقاف المحاولة مؤقتاً. برجاء المحاولة بعد ' . max(1, $minutes) . ' دقيقة.');
        }

        $account = EmployeeAccount::query()
            ->withoutGlobalScopes()
            ->where('username', $data['username'])
            ->first();

        if (! $account || ! Hash::check($data['password'], $account->password)) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);

            if ($account) {
                $this->registerFailure($account, $maxAttempts, $lockoutMinutes);
            }

            return $this->failed($request, $deviceCookie, 'اسم الدخول أو كلمة المرور غير صحيحة.');
        }

        if (! $account->is_active) {
            return $this->failed($request, $deviceCookie, 'تم إيقاف حسابك، برجاء مراجعة الإدارة.');
        }

        if ($account->isLocked()) {
            $minutes = (int) max(1, ceil(now()->diffInMinutes($account->locked_until)));

            return $this->failed($request, $deviceCookie, 'تم إيقاف الحساب مؤقتاً بسبب محاولات دخول خاطئة. برجاء المحاولة بعد ' . $minutes . ' دقيقة.');
        }

        $deviceHash = hash('sha256', $deviceToken);

        if (! $account->isDeviceBound()) {
            $account->forceFill([
                'device_token_hash' => $deviceHash,
                'device_bound_at' => now(),
                'pending_device_token_hash' => null,
                'device_requested_at' => null,
            ])->save();
        } elseif (! hash_equals((string) $account->device_token_hash, $deviceHash)) {
            $account->forceFill([
                'pending_device_token_hash' => $deviceHash,
                'device_requested_at' => now(),
            ])->save();

            RateLimiter::clear($throttleKey);

            return $this->failed(
                $request,
                $deviceCookie,
                'تمت محاولة الدخول من جهاز جديد. برجاء التواصل مع الإدارة لاعتماد الجهاز ثم المحاولة مرة أخرى.',
            );
        }

        RateLimiter::clear($throttleKey);

        $account->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        Auth::guard('employee')->login($account);
        $request->session()->regenerate();

        $target = $account->must_change_password ? 'portal.password' : 'portal.home';

        return redirect()->intended(route($target))->withCookie($deviceCookie);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('employee')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    protected function failed(Request $request, Cookie $cookie, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only('username'))
            ->withErrors(['username' => $message])
            ->withCookie($cookie);
    }

    protected function registerFailure(EmployeeAccount $account, int $maxAttempts, int $lockoutMinutes): void
    {
        $attempts = (int) $account->failed_attempts + 1;

        $account->forceFill([
            'failed_attempts' => $attempts,
            'locked_until' => $attempts >= $maxAttempts ? now()->addMinutes($lockoutMinutes) : null,
        ])->save();
    }

    protected function deviceToken(Request $request): string
    {
        $raw = $request->cookie(self::DEVICE_COOKIE);
        $token = is_string($raw) ? trim($raw) : '';

        if ($token !== '' && strlen($token) >= 20) {
            return $token;
        }

        return Str::random(40);
    }

    protected function deviceCookie(Request $request, ?string $token = null): Cookie
    {
        return cookie()->make(
            self::DEVICE_COOKIE,
            $token ?? $this->deviceToken($request),
            60 * 24 * 365 * 2,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }
}
