<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user()->isSuperAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('exhibitor.dashboard');
    }
}
