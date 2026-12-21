<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Super admins must set up TOTP 2FA before using the admin panel. */
class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuperAdmin() && config('expotrack.security.require_admin_2fa') && ! $user->hasTwoFactorEnabled()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Two-factor authentication is required.'], 403)
                : redirect()->route('security.show')->with('warning', 'Two-factor authentication is mandatory for super admins. Please set it up to continue.');
        }

        return $next($request);
    }
}
