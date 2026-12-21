<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\Leads\LeadRequest;
use App\Models\Lead;
use App\Services\LeadService;
use App\Services\PendingCardStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

/** Lead creation shared by the exhibitor and admin panels. */
trait HandlesLeadSubmission
{
    protected function storeLead(LeadRequest $request, LeadService $leads, PendingCardStore $cards): JsonResponse|RedirectResponse
    {
        $participation = $request->participation();
        $data = $request->validated();

        $dupes = $leads->findDuplicates($participation->exhibitor_id, $participation->event_id, $data['mobile'], $data['email'] ?? null);

        if ($dupes['same_event'] && ! $request->boolean('save_anyway')) {
            $payload = $this->duplicatePayload($dupes['same_event'], $dupes['other_events']);

            return $request->expectsJson()
                ? response()->json(['message' => 'A lead with this mobile already exists at this event.', ...$payload], 409)
                : back()->withInput()->with('duplicate', $payload);
        }

        $voice = [];
        foreach ((array) $request->file('voice_notes', []) as $i => $file) {
            $voice[] = ['file' => $file, 'duration' => (int) $request->input("voice_durations.$i", 0)];
        }

        $lead = $leads->create(
            $data,
            $participation,
            $request->user(),
            $cards->pull($request->user(), $data['card_token'] ?? null),
            $voice,
            $request->boolean('save_anyway') ? $dupes['same_event'] : null,
        );

        $url = lead_route('saved', $lead);

        return $request->expectsJson()
            ? response()->json(['reference_no' => $lead->reference_no, 'redirect' => $url], 201)
            : redirect($url);
    }

    /**
     * @param  Collection<int, Lead>  $others
     * @return array<string, mixed>
     */
    protected function duplicatePayload(?Lead $same, Collection $others): array
    {
        return [
            'duplicate' => $same ? [
                'reference_no' => $same->reference_no,
                'name' => $same->name,
                'company_name' => $same->company_name,
                'created_at' => $same->created_at->format('d M Y, h:i A'),
                'url' => lead_route('show', $same),
            ] : null,
            'other_events' => $others->map(fn (Lead $l) => [
                'reference_no' => $l->reference_no,
                'event' => $l->event?->name,
                'created_at' => $l->created_at->format('d M Y'),
                'url' => lead_route('show', $l),
            ])->values()->all(),
        ];
    }
}
