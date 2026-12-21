<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadFollowupController extends Controller
{
    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
            'follow_up_date' => ['nullable', 'date'],
            'lead_status' => ['nullable', Rule::enum(LeadStatus::class)],
        ]);

        DB::transaction(function () use ($lead, $data, $request) {
            $lead->followups()->create([...$data, 'user_id' => $request->user()->id]);

            $lead->fill(array_filter([
                'follow_up_date' => $data['follow_up_date'] ?? null,
                'lead_status' => $data['lead_status'] ?? null,
            ]))->save();
        });

        activity()->log('lead.followup_added', $lead);

        return back()->with('status', 'Follow-up note added.');
    }
}
