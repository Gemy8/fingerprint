<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;

class EnsureFilamentUserCanAccessPanel extends Middleware
{
    protected function authenticate($request, array $guards): void
    {
        $guard = Filament::auth();

        if (! $guard->check()) {
            $this->unauthenticated($request, $guards);

            return;
        }

        $this->auth->shouldUse(Filament::getAuthGuard());

        /** @var Model $user */
        $user = $guard->user();
        $panel = Filament::getCurrentOrDefaultPanel();

        $canAccess = $user instanceof FilamentUser
            ? $user->canAccessPanel($panel)
            : config('app.env') === 'local';

        if ($canAccess) {
            return;
        }

        $message = method_exists($user, 'panelAccessDeniedMessage')
            ? $user->panelAccessDeniedMessage()
            : 'لا يمكنك الدخول إلى لوحة التحكم، يرجى مراجعة الدعم الفني.';

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        throw new HttpResponseException(
            redirect()
                ->to(Filament::getLoginUrl())
                ->withErrors(['data.email' => $message])
        );
    }

    protected function redirectTo($request): ?string
    {
        return Filament::getLoginUrl();
    }
}
