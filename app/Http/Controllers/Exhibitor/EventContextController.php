<?php

namespace App\Http\Controllers\Exhibitor;

use App\Http\Controllers\Controller;
use App\Services\ExhibitorContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventContextController extends Controller
{
    public function update(Request $request, ExhibitorContext $context): RedirectResponse
    {
        $request->validate(['participation_id' => ['required', 'integer']]);

        abort_unless($context->switchTo($request->integer('participation_id')), 404);

        return back()->with('status', 'Switched to '.$context->current()?->event?->name.'.');
    }
}
