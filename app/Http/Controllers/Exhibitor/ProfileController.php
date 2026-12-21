<?php

namespace App\Http\Controllers\Exhibitor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __invoke(Request $request): View
    {
        $exhibitor = $request->user()->exhibitor->load(['participations' => fn ($q) => $q->with('event')->latest()]);
        $this->authorize('view', $exhibitor);

        return view('exhibitor.profile', ['exhibitor' => $exhibitor, 'user' => $request->user()]);
    }
}
