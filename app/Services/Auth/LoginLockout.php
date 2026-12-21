<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Cache;

/**
 * Progressive lockout per login identifier + IP.
 * Every `lockout_threshold` failures lock the pair for the next step in
 * `lockout_steps` minutes (1, 5, 15, 60 by default).
 */
class LoginLockout
{
    public function key(string $login, ?string $ip): string
    {
        return 'login-lockout:'.sha1(mb_strtolower(trim($login)).'|'.$ip);
    }

    /** Seconds until the pair is unlocked (0 = not locked). */
    public function secondsRemaining(string $login, ?string $ip): int
    {
        $until = (int) Cache::get($this->key($login, $ip).':until', 0);

        return max(0, $until - now()->getTimestamp());
    }

    public function recordFailure(string $login, ?string $ip): void
    {
        $key = $this->key($login, $ip);
        $failures = (int) Cache::get($key.':failures', 0) + 1;
        Cache::put($key.':failures', $failures, now()->addDay());

        $threshold = max(1, (int) config('expotrack.security.lockout_threshold', 5));
        if ($failures % $threshold === 0) {
            $steps = config('expotrack.security.lockout_steps', [1, 5, 15, 60]);
            $level = min(intdiv($failures, $threshold) - 1, count($steps) - 1);
            Cache::put($key.':until', now()->addMinutes($steps[$level])->getTimestamp(), now()->addDay());
        }
    }

    public function clear(string $login, ?string $ip): void
    {
        $key = $this->key($login, $ip);
        Cache::forget($key.':failures');
        Cache::forget($key.':until');
    }
}
