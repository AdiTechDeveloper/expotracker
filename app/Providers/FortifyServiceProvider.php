<?php

namespace App\Providers;

use App\Actions\Auth\EnsureLoginIsNotLockedOut;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Our own Blade views.
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        $this->app->singleton(\Laravel\Fortify\Contracts\PasswordConfirmedResponse::class, \App\Http\Responses\PasswordConfirmedResponse::class);

        // Log in with username OR email. Inactive users / exhibitors get the same
        // generic error as a wrong password, so nothing leaks about the account.
        Fortify::authenticateUsing(function (Request $request) {
            $login = Str::lower(trim((string) $request->input('login')));
            $password = (string) $request->input('password');

            if ($login === '' || $password === '') {
                return null;
            }

            $user = User::query()
                ->where(fn ($q) => $q->where('username', $login)->orWhere('email', $login))
                ->first();

            if (! $user || ! Hash::check($password, $user->password) || ! $user->canLogIn()) {
                return null;
            }

            return $user;
        });

        // "Confirm password" (before 2FA setup and sensitive actions): check the current
        // user's hash directly. The default looks up users by the virtual `login` field.
        Fortify::confirmPasswordsUsing(function (User $user, ?string $password) {
            return $password !== null && $password !== '' && Hash::check($password, $user->password) && $user->canLogIn();
        });

        Fortify::authenticateThrough(fn () => [
            EnsureLoginIsNotLockedOut::class,
            CanonicalizeUsername::class,
            RedirectIfTwoFactorAuthenticatable::class,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]);

        // 5 attempts per username+IP per minute (progressive lockout on top, see LoginLockout).
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('login')).'|'.$request->ip());
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id').'|'.$request->ip());
        });
    }
}
