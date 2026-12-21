<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLeadSubmission;
use App\Models\Participation;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DuplicateCheckController extends Controller
{
    use HandlesLeadSubmission;

    public function __invoke(Request $request, LeadService $leads): JsonResponse
    {
        $data = $request->validate([
            'participation_id' => ['required', 'integer'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'max:150'],
        ]);

        $participation = Participation::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->where('exhibitor_id', $request->user()->exhibitor_id ?? 0))
            ->findOrFail($data['participation_id']);

        $dupes = $leads->findDuplicates($participation->exhibitor_id, $participation->event_id, $data['mobile'] ?? null, $data['email'] ?? null);

        return response()->json($this->duplicatePayload($dupes['same_event'], $dupes['other_events']));
    }
}
