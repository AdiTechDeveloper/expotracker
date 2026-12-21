<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('auth.security', [
            'user' => $user,
            'pending2fa' => filled($user->two_factor_secret) && $user->two_factor_confirmed_at === null,
            'enabled2fa' => $user->hasTwoFactorEnabled(),
            'twoFactorRequired' => $user->isSuperAdmin() && config('expotrack.security.require_admin_2fa'),
            // Recovery codes are only shown right after they were (re)generated.
            'showRecoveryCodes' => in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true),
        ]);
    }
}
