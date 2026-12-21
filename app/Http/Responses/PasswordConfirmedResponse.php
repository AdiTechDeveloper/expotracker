<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Fortify;

/**
 * After confirming the password, go back to the page the user came from. If the
 * confirmation interrupted a button (POST/PUT/DELETE), tell them to press it again.
 */
class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        $repeat = (bool) $request->session()->pull('password_confirm.repeat_action', false);
        $redirect = redirect()->intended(Fortify::redirects('password-confirmation'));

        return $repeat
            ? $redirect->with('status', 'Password confirmed. Now press the same button again to finish (for example “Generate login”). You will not be asked again for the next 15 minutes.')
            : $redirect;
    }
}
