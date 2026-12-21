<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.change-password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        // The `auth.session` middleware stores the new hash for this session at the
        // end of the request; every other device holding the old hash is logged out.
        $request->session()->regenerate();

        activity()->log('auth.password_changed', $user);

        return redirect()->route('home')->with('status', 'Your password has been changed. Other devices have been logged out.');
    }
}
