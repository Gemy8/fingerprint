<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    /**
     * حالة تحميل واضحة على زرار «تسجيل الدخول».
     *
     * الزرار بيتبعت والرد بياخد لحظة، وكان بيبان مفيش حاجة بتحصل. السكربت
     * ده بيخلي الزرار يقول «جاري تسجيل الدخول...» ويعرض علامة تحميل من أول
     * لحظة، وبيرجع لحالته لو الدخول فشل (باسورد غلط مثلاً).
     */
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
            fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
    .rb-login-busy { cursor: progress !important; opacity: .85; }
    .rb-login-busy > svg.fi-loading-indicator:first-of-type { display: inline-block !important; animation: rb-login-spin 1s linear infinite; }
    .rb-login-busy > span[x-show]:not([x-text]) { display: none !important; }
    .rb-login-busy > span[x-text] { display: inline !important; }
    @keyframes rb-login-spin { to { transform: rotate(360deg); } }
</style>
<script>
    (function () {
        var form = document.querySelector('form[wire\\:submit="authenticate"]');
        if (!form) { return; }
        var btn = form.querySelector('button[type="submit"]');
        if (!btn) { return; }

        var message = btn.querySelector('span[x-text]');
        if (message && !message.textContent.trim()) { message.textContent = 'جاري تسجيل الدخول...'; }

        function busy(on) {
            btn.classList.toggle('rb-login-busy', on);
            if (on) { btn.setAttribute('aria-busy', 'true'); } else { btn.removeAttribute('aria-busy'); }
        }

        function stop() { busy(false); }

        form.addEventListener('submit', function () { busy(true); }, true);

        function hook() {
            Livewire.hook('commit', function (payload) {
                payload.succeed(stop);
                payload.fail(stop);
            });
        }

        if (window.Livewire) { hook(); } else { document.addEventListener('livewire:init', hook); }
        window.addEventListener('pageshow', stop);
    })();
</script>
HTML),
            scopes: static::class,
        );
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        /** @var SessionGuard $authGuard */
        $authGuard = Filament::auth();
        $authProvider = $authGuard->getProvider();
        $credentials = $this->getCredentialsFromFormData($data);
        $user = $authProvider->retrieveByCredentials($credentials);

        if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
            $this->userUndertakingMultiFactorAuthentication = null;

            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        if ($user instanceof User && $message = $user->panelAccessDeniedMessage()) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwAccessDeniedValidationException($message);
        }

        if (! $authGuard->attemptWhen($credentials, function (Authenticatable $user): bool {
            if (! ($user instanceof FilamentUser)) {
                return true;
            }

            return $user->canAccessPanel(Filament::getCurrentOrDefaultPanel());
        }, $data['remember'] ?? false)) {
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function throwAccessDeniedValidationException(string $message): never
    {
        throw ValidationException::withMessages([
            'data.email' => $message,
        ]);
    }
}
