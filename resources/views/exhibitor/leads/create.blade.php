<x-layouts.exhibitor title="New lead">
    @if (! $participation)
        <x-empty title="No active event" message="You are not part of an active event yet. Please contact the organiser." />
    @elseif (! $participation->isAcceptingLeads())
        <div class="card card-body">
            <x-empty title="Lead capture is closed for this event"
                     :message="$participation->event->name.' is '.strtolower($participation->event->status->label()).'. Switch to an active event from the header, or contact the organiser.'" />
        </div>
    @else
        <div class="mb-3 flex items-center justify-between">
            <h1 class="text-lg font-bold text-slate-900">New lead</h1>
            <span class="truncate text-xs text-slate-500">{{ $participation->event->name }} · Stall {{ $participation->stall_number }}</span>
        </div>
        @include('leads._create-form', [
            'action' => route('exhibitor.leads.store'),
            'duplicateUrl' => route('exhibitor.leads.duplicate-check'),
            'ocrUrl' => Route::has('exhibitor.ocr') ? route('exhibitor.ocr') : null,
            'categories' => $categories,
            'participationField' => new \Illuminate\Support\HtmlString('<input type="hidden" name="participation_id" value="'.(int) $participation->id.'">'),
        ])
    @endif
</x-layouts.exhibitor>
