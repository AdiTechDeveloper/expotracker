<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replaces Laravel's `password.confirm` middleware. For POST/PUT/DELETE requests the
 * user is sent back to the page they came from after confirming (re-submitting a POST
 * via a GET redirect would fail), and asked to repeat the action.
 */
class RequirePasswordConfirmation
{
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null, ?int $timeout = null): Response
    {
        $timeout ??= (int) config('auth.password_timeout', 900);
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if (now()->getTimestamp() - $confirmedAt < $timeout) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Password confirmation required.'], 423);
        }

        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : url()->previous());

        return redirect()->route('password.confirm')->with(
            'warning',
            $request->isMethod('GET') ? 'Please confirm your password to continue.' : 'Please confirm your password, then repeat the action.'
        );
    }
}
