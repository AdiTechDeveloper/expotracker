<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs the user out after N minutes without any request. */
class SessionIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $limit = max(1, (int) config('expotrack.security.idle_timeout_minutes', 30)) * 60;
            $last = (int) $request->session()->get('last_activity_at', 0);

            if ($last > 0 && now()->getTimestamp() - $last > $limit) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson()
                    ? response()->json(['message' => 'Session expired.'], 401)
                    : redirect()->route('login')->with('warning', 'You were logged out after a period of inactivity.');
            }

            $request->session()->put('last_activity_at', now()->getTimestamp());
        }

        return $next($request);
    }
}
