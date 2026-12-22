<x-layouts.exhibitor title="Dashboard">
    <section class="relative isolate mb-5 overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-white via-white to-indigo-50 p-5 text-slate-900 shadow-lg shadow-indigo-950/5 sm:p-6">
        <div class="pointer-events-none absolute -top-20 -right-16 -z-10 size-64 rounded-full bg-indigo-200/50 blur-3xl" aria-hidden="true"></div>
        <p class="text-xs font-bold tracking-[0.16em] text-indigo-700 uppercase">ExpoTrack · Visitor follow-up</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">Hello, {{ auth()->user()->name }}!</h1>
        <p class="mt-1 text-sm text-slate-600">
            @if ($participation)
                {{ $participation->event?->name }} · Stall {{ $participation->stall_number }}
            @else
                Enter your visitor's details here.
            @endif
        </p>
        <p class="mt-3 max-w-xl text-sm text-slate-600">Save the company and phone number to make follow-up easier.</p>
        <a href="{{ route('exhibitor.leads.create') }}" class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-3 text-base font-bold text-white shadow-md shadow-indigo-900/10 transition hover:from-indigo-700 hover:to-violet-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 sm:w-auto">
            <span aria-hidden="true">+</span> Capture a new lead
        </a>
        <p class="mt-2 text-xs text-slate-500">Tap here to save visitor details.</p>
    </section>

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
