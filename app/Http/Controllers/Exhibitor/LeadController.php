<?php

namespace App\Http\Controllers\Exhibitor;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Http\Controllers\Concerns\HandlesLeadSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\LeadRequest;
use App\Models\EnquiryCategory;
use App\Models\Lead;
use App\Models\Participation;
use App\Services\ExhibitorContext;
use App\Services\LeadService;
use App\Services\PendingCardStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    use HandlesLeadSubmission;

    public function __construct(private ExhibitorContext $context) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);
        $exhibitor = $request->user()->exhibitor;

        // Default the event filter to the current context; "all" shows every event.
        $filters = $request->only(['q', 'event_id', 'category_id', 'status', 'from', 'to', 'source']);
        if (! $request->has('event_id')) {
            $filters['event_id'] = $this->context->current()?->event_id;
        }

        $leads = Lead::query()
            ->ownedBy($exhibitor)
            ->filter($filters)
            ->with(['event:id,name,code', 'category:id,name'])
            ->withCount('voiceNotes')
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('exhibitor.leads.index', [
            'leads' => $leads,
            'filters' => $filters,
            'events' => Participation::query()->where('exhibitor_id', $exhibitor->id)->with('event')->get()
                ->filter(fn ($p) => $p->event)->mapWithKeys(fn ($p) => [$p->event_id => $p->event->name]),
            'categories' => EnquiryCategory::query()->ordered()->pluck('name', 'id'),
            'canExport' => $request->user()->can('export', Lead::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        return view('exhibitor.leads.create', [
            'participation' => $this->context->current(),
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

        return view('exhibitor.leads.saved', ['lead' => $lead]);
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);

        return view('exhibitor.leads.show', ['lead' => $this->loadDetail($lead)]);
    }

    public function edit(Lead $lead): View
    {
        $this->authorize('update', $lead);

        return view('exhibitor.leads.edit', [
            'lead' => $lead,
            'categories' => EnquiryCategory::query()->active()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function update(LeadRequest $request, Lead $lead, LeadService $leads): RedirectResponse
    {
        $leads->update($lead, $request->validated(), $request->user());

        return redirect()->route('exhibitor.leads.show', $lead)->with('status', 'Lead updated.');
    }

    private function loadDetail(Lead $lead): Lead
    {
        return $lead->load(['event', 'participation', 'category', 'creator', 'duplicateOf',
            'followups.user', 'voiceNotes.uploader', 'whatsappMessages']);
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return LeadStatus::options();
    }

    /** @return array<string, string> */
    public static function sourceOptions(): array
    {
        return LeadSource::options();
    }
}
