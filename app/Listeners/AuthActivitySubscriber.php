<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\LoginLockout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;

/** Audit trail + lockout bookkeeping for authentication events. */
class AuthActivitySubscriber
{
    public function __construct(private ActivityLogger $log, private LoginLockout $lockout) {}

    public function onLogin(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;
        $ip = request()->ip();

        foreach (array_filter([request()->input('login'), $user->username, $user->email]) as $login) {
            $this->lockout->clear((string) $login, $ip);
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->saveQuietly();
        $this->log->log('auth.login', $user, [], $user);
    }

    public function onFailed(Failed $event): void
    {
        $login = (string) ($event->credentials['login'] ?? request()->input('login', ''));
        if ($login !== '') {
            $this->lockout->recordFailure($login, request()->ip());
        }

        // Log the identifier that was tried, never the password.
        $this->log->log('auth.login_failed', null, ['login' => Str::limit($login, 100)]);
    }

    public function onLockout(Lockout $event): void
    {
        $this->log->log('auth.lockout', null, ['login' => Str::limit((string) $event->request->input('login'), 100)]);
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user) {
            $this->log->log('auth.logout', $event->user, [], $event->user);
        }
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->log->log('auth.password_reset', $event->user, [], $event->user);
    }

    public function onTwoFactor(object $event): void
    {
        $action = match ($event::class) {
            TwoFactorAuthenticationEnabled::class => 'auth.2fa_enabled',
            TwoFactorAuthenticationConfirmed::class => 'auth.2fa_confirmed',
            TwoFactorAuthenticationDisabled::class => 'auth.2fa_disabled',
            RecoveryCodesGenerated::class => 'auth.2fa_recovery_codes_generated',
            default => 'auth.2fa',
        };
        $this->log->log($action, $event->user, [], $event->user);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
            TwoFactorAuthenticationEnabled::class => 'onTwoFactor',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactor',
            TwoFactorAuthenticationDisabled::class => 'onTwoFactor',
            RecoveryCodesGenerated::class => 'onTwoFactor',
        ];
    }
}
