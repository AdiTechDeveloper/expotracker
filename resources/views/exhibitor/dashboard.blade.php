<x-layouts.exhibitor title="Dashboard">
    <x-page-header title="Hello, {{ auth()->user()->name }}"
                   :subtitle="$participation ? $participation->event?->name.' · Stall '.$participation->stall_number : 'Your leads at a glance'" />

    <a href="{{ route('exhibitor.leads.create') }}" class="btn btn-primary mb-4 w-full py-3 text-base">+ Capture a new lead</a>

    <div class="mb-4 grid grid-cols-2 gap-3">
        <x-stat label="Today" :value="number_format($totals['today'])" />
        <x-stat label="Total leads" :value="number_format($totals['total'])" />
        <x-stat label="Interested" :value="number_format($totals['interested'])" />
        <x-stat label="WhatsApp sent" :value="number_format($totals['wa_sent'])" :hint="$totals['wa_failed'] ? $totals['wa_failed'].' failed' : null" />
    </div>

    <section class="card card-body mb-4">
        <h2 class="card-title mb-3">Leads per day</h2>
        <div class="h-48"><canvas data-chart="{{ $dailyChart }}" aria-label="Leads per day chart" role="img"></canvas></div>
    </section>

    @if ($followUps->isNotEmpty())
        <section class="card mb-4 overflow-hidden">
            <div class="card-body pb-0"><h2 class="card-title">Follow-ups due</h2></div>
            <ul class="mt-2 divide-y divide-slate-100">
                @foreach ($followUps as $lead)
                    <li><a href="{{ route('exhibitor.leads.show', $lead) }}" class="flex items-center justify-between px-5 py-2.5 text-sm hover:bg-slate-50">
                        <span><span class="font-medium">{{ $lead->displayName() }}</span><span class="block text-xs text-slate-500">{{ $lead->company_name }}</span></span>
                        <x-badge :color="$lead->follow_up_date->isPast() ? 'red' : 'amber'">{{ $lead->follow_up_date->format('d M') }}</x-badge>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card mb-4 overflow-hidden">
        <div class="card-body flex items-center justify-between pb-0">
            <h2 class="card-title">Latest leads</h2>
            <a href="{{ route('exhibitor.leads.index') }}" class="text-sm text-indigo-700">See all</a>
        </div>
        <ul class="mt-2 divide-y divide-slate-100">
            @forelse ($recent as $lead)
                <li><a href="{{ route('exhibitor.leads.show', $lead) }}" class="flex items-center justify-between px-5 py-2.5 text-sm hover:bg-slate-50">
                    <span class="min-w-0"><span class="font-medium">{{ $lead->displayName() }}</span><span class="block truncate text-xs text-slate-500">{{ $lead->company_name }}</span></span>
                    <span class="shrink-0 text-xs text-slate-400">{{ $lead->created_at->diffForHumans() }}</span>
                </a></li>
            @empty
                <li class="px-5 py-4 text-sm text-slate-500">No leads yet. Tap “Capture a new lead” to start.</li>
            @endforelse
        </ul>
    </section>

    @if ($totals['total'])
        <section class="card card-body">
            <h2 class="card-title mb-3">Lead status</h2>
            <div class="h-56"><canvas data-chart="{{ $statusChart }}" aria-label="Lead status chart" role="img"></canvas></div>
        </section>
    @endif
</x-layouts.exhibitor>
