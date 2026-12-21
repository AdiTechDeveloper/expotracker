<?php

use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RequirePasswordConfirmation;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionIdleTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureUserIsActive::class,
            'password.confirm' => RequirePasswordConfirmation::class,
            'idle' => SessionIdleTimeout::class,
            'password.changed' => EnsurePasswordIsChanged::class,
            '2fa.admin' => EnsureAdminTwoFactor::class,
        ]);

        // Fortify's own authenticated routes (2FA setup, password confirm) also
        // get the active / idle checks.
        $middleware->appendToGroup('web', [EnsureUserIsActive::class, SessionIdleTimeout::class]);

        // The WhatsApp webhook is called by Meta: signature-verified, not CSRF.
        $middleware->validateCsrfTokens(except: ['webhooks/whatsapp/*']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
