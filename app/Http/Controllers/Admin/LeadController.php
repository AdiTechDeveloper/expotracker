<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesLeadSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\LeadRequest;
use App\Models\EnquiryCategory;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Services\LeadService;
use App\Services\PendingCardStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    use HandlesLeadSubmission;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        $filters = $request->only(['q', 'event_id', 'exhibitor_id', 'category_id', 'source', 'status', 'whatsapp_status', 'from', 'to']);

        $leads = Lead::query()
            ->filter($filters)
            ->with(['event:id,name,code', 'exhibitor:id,company_name', 'participation:id,stall_number', 'category:id,name'])
            ->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'filters' => $filters,
            'events' => Event::query()->orderByDesc('start_date')->pluck('name', 'id'),
            'exhibitors' => Exhibitor::query()->orderBy('company_name')->pluck('company_name', 'id'),
            'categories' => EnquiryCategory::query()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        // Admin registers on behalf of an exhibitor: pick event + exhibitor (participation) explicitly.
        $options = Participation::query()->acceptingLeads()->with(['event', 'exhibitor'])->get()
            ->sortBy(fn ($p) => $p->event->name.'|'.$p->exhibitor->company_name)
            ->groupBy(fn ($p) => $p->event->name.' ('.$p->event->code.')')
            ->map(fn ($group) => $group->mapWithKeys(fn ($p) => [$p->id => $p->exhibitor->company_name.' · Stall '.$p->stall_number]));

        return view('admin.leads.create', [
            'participationOptions' => $options,
            'selected' => $request->integer('participation_id') ?: null,
            'categories' => EnquiryCategory::query()->active()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function store(LeadRequest $request, LeadService $leads, PendingCardStore $cards): JsonResponse|RedirectResponse
    {
        return $this->storeLead($request, $leads, $cards);
    }

    public function saved(Lead $lead): View
    {
        $this->authorize('view', $lead);

        return view('admin.leads.saved', ['lead' => $lead]);
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);

        $lead->load(['event', 'exhibitor', 'participation', 'category', 'creator', 'duplicateOf', 'followups.user', 'voiceNotes.uploader', 'whatsappMessages']);

        return view('admin.leads.show', compact('lead'));
    }

    public function edit(Lead $lead): View
    {
        $this->authorize('update', $lead);

        return view('admin.leads.edit', [
            'lead' => $lead,
            'categories' => EnquiryCategory::query()->active()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function update(LeadRequest $request, Lead $lead, LeadService $leads): RedirectResponse
    {
        $leads->update($lead, $request->validated(), $request->user());

        return redirect()->route('admin.leads.show', $lead)->with('status', 'Lead updated.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        $lead->delete();
        activity()->log('lead.deleted', $lead, ['reference_no' => $lead->reference_no]);

        return redirect()->route('admin.leads.index')->with('status', 'Lead '.$lead->reference_no.' deleted.');
    }
}
