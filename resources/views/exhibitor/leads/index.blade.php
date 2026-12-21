<x-layouts.exhibitor title="My leads">
    <x-page-header title="My leads" :subtitle="$leads->total().' '.\Illuminate\Support\Str::plural('lead', $leads->total())">
        <x-slot:actions>
            @if ($canExport && Route::has('exhibitor.leads.export'))
                @include('exports._button', ['route' => 'exhibitor.leads.export', 'filters' => $filters, 'class' => 'btn-sm'])
                <a href="{{ route('exhibitor.exports.index') }}" class="btn btn-ghost btn-sm">My exports</a>
            @endif
            <a href="{{ route('exhibitor.leads.create') }}" class="btn btn-primary btn-sm">+ New</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" x-data="toggle" class="card card-body mb-4 space-y-3">
        <div class="flex gap-2">
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Search name, mobile, company, ref" aria-label="Search">
            <button class="btn btn-primary">Go</button>
        </div>
        <button type="button" class="text-xs font-medium text-indigo-600" x-on:click="toggle">More filters</button>
        <div class="grid gap-3 sm:grid-cols-3" x-show="open" x-cloak>
            <select name="event_id" class="input" aria-label="Event">
                <option value="">All events</option>
                @foreach ($events as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['event_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach
            </select>
            <select name="category_id" class="input" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach
            </select>
            <select name="status" class="input" aria-label="Status">
                <option value="">Any status</option>
                @foreach (\App\Enums\LeadStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input" aria-label="From date">
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input" aria-label="To date">
            <a href="{{ route('exhibitor.leads.index', ['event_id' => '']) }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    @if ($leads->isEmpty())
        <div class="card"><x-empty title="No leads found" message="Leads you capture will appear here.">
            <a href="{{ route('exhibitor.leads.create') }}" class="btn btn-primary">Capture a lead</a></x-empty></div>
    @else
        <ul class="space-y-2">
            @foreach ($leads as $lead)
                <li>
                    <a href="{{ route('exhibitor.leads.show', $lead) }}" class="card block p-4 hover:border-indigo-300">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-slate-900">{{ $lead->displayName() }}</div>
                                <div class="truncate text-sm text-slate-600">{{ $lead->company_name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $lead->displayMobile() }}</div>
                            </div>
                            <div class="shrink-0 text-right">
                                <x-badge :color="$lead->lead_status->color()">{{ $lead->lead_status->label() }}</x-badge>
                                <div class="mt-1 text-xs text-slate-400">{{ $lead->created_at->format('d M, h:i A') }}</div>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-xs text-slate-500">
                            <span class="rounded bg-slate-100 px-1.5 py-0.5">{{ $lead->event?->name }}</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">{{ $lead->reference_no }}</span>
                            @if ($lead->source === \App\Enums\LeadSource::VcardScan)<span class="rounded bg-indigo-50 px-1.5 py-0.5 text-indigo-700">V-Card</span>@endif
                            @if ($lead->category)<span class="rounded bg-slate-100 px-1.5 py-0.5">{{ $lead->category->name }}</span>@endif
                            @if ($lead->voice_notes_count)<span class="rounded bg-slate-100 px-1.5 py-0.5">🎙 {{ $lead->voice_notes_count }}</span>@endif
                            @if ($lead->whatsapp_status)<span class="rounded bg-green-50 px-1.5 py-0.5 text-green-700">WhatsApp: {{ $lead->whatsapp_status->label() }}</span>@endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $leads->links() }}</div>
    @endif
</x-layouts.exhibitor>
