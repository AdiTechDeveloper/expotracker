<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Forces a password change when an admin generated the credentials. */
class EnsurePasswordIsChanged
{
    private const ALLOWED = ['password.change', 'password.change.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'You must change your password first.'], 403)
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}
