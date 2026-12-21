<?php

namespace App\Actions\Auth;

use App\Services\Auth\LoginLockout;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** First step of the Fortify login pipeline. */
class EnsureLoginIsNotLockedOut
{
    public function __construct(private LoginLockout $lockout) {}

    public function handle(Request $request, Closure $next)
    {
        $seconds = $this->lockout->secondsRemaining((string) $request->input('login'), $request->ip());

        if ($seconds > 0) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'login' => 'Too many failed attempts. Please try again in '.max(1, (int) ceil($seconds / 60)).' minute(s).',
            ]);
        }

        return $next($request);
    }
}
