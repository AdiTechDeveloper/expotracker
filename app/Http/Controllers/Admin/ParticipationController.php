<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ParticipationRequest;
use App\Models\Participation;
use Illuminate\Http\RedirectResponse;

class ParticipationController extends Controller
{
    public function store(ParticipationRequest $request): RedirectResponse
    {
        $participation = Participation::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity()->log('participation.created', $participation, $participation->only(['event_id', 'exhibitor_id', 'stall_number']));

        return back()->with('status', 'Exhibitor added to the event (stall '.$participation->stall_number.').');
    }

    public function update(ParticipationRequest $request, Participation $participation): RedirectResponse
    {
        $participation->update([...$request->validated(), 'is_active' => $request->boolean('is_active')]);
        activity()->log('participation.updated', $participation, $participation->only(['stall_number', 'hall', 'is_active']));

        return back()->with('status', 'Stall details saved.');
    }

    public function toggle(Participation $participation): RedirectResponse
    {
        $this->authorize('update', $participation);

        $participation->update(['is_active' => ! $participation->is_active]);
        activity()->log($participation->is_active ? 'participation.activated' : 'participation.deactivated', $participation);

        return back()->with('status', $participation->is_active ? 'Participation activated.' : 'Participation deactivated: no new leads can be saved for it.');
    }

    public function destroy(Participation $participation): RedirectResponse
    {
        $this->authorize('delete', $participation);

        if ($participation->leads()->withTrashed()->exists()) {
            return back()->with('error', 'This stall already has leads. Deactivate it instead of removing it.');
        }

        $participation->delete();
        activity()->log('participation.deleted', null, $participation->only(['event_id', 'exhibitor_id', 'stall_number']));

        return back()->with('status', 'Exhibitor removed from the event.');
    }
}
