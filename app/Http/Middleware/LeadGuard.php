<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LeadGuard
{
    public function handle(Request $request, Closure $next)
    {
        $pass = (string) config('lead.password');

        if ($pass === '' || hash_equals($pass, (string) $request->getPassword())) {
            return $next($request);
        }

        return response('Login required', 401, ['WWW-Authenticate' => 'Basic realm="Leads"']);
    }
}
