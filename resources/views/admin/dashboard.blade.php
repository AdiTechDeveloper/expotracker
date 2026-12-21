<x-layouts.admin title="Dashboard">
    <x-page-header title="Dashboard" :subtitle="'Leads from '.$from->format('d M Y').' to '.$to->format('d M Y')" />

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_160px_160px_auto]">
        <select name="event_id" class="input" aria-label="Event" data-autosubmit>
            <option value="">All events</option>
            @foreach ($events as $id => $name)<option value="{{ $id }}" @selected($eventId === $id)>{{ $name }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input" aria-label="To">
        <button class="btn btn-secondary">Apply</button>
    </form>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat label="Total leads" :value="number_format($totals['total'])" :hint="number_format($periodTotals['total']).' in selected period'" />
        <x-stat label="Today" :value="number_format($totals['today'])" />
        <x-stat label="Card scans" :value="$totals['total'] ? round($totals['scanned'] * 100 / $totals['total']).'%' : '—'" :hint="number_format($totals['scanned']).' scanned'" />
        <x-stat label="WhatsApp sent" :value="number_format($totals['wa_sent'])" :hint="$totals['wa_failed'].' failed · '.$waQueued.' queued'" />
        <x-stat label="Active events" :value="$activeEvents" />
        <x-stat label="Active exhibitors" :value="$exhibitorCount" />
        <x-stat label="Interested" :value="number_format($totals['interested'])" />
        <x-stat label="Converted" :value="number_format($totals['converted'])" />
    </div>

    <div class="mb-5 grid gap-5 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2">
            <h2 class="card-title mb-3">Leads per day</h2>
            <div class="h-64"><canvas data-chart="{{ $dailyChart }}" aria-label="Leads per day chart" role="img"></canvas></div>
        </section>
        <section class="card card-body">
            <h2 class="card-title mb-3">By enquiry category</h2>
            @if ($periodTotals['total'])
                <div class="h-64"><canvas data-chart="{{ $categoryChart }}" aria-label="Leads by category chart" role="img"></canvas></div>
            @else
                <p class="text-sm text-slate-500">No leads in this period.</p>
            @endif
        </section>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="card-body pb-0"><h2 class="card-title">Top exhibitors</h2></div>
            @if ($topExhibitors->isEmpty())
                <p class="card-body text-sm text-slate-500">No leads in this period.</p>
            @else
                <table class="table mt-3">
                    <thead><tr><th>#</th><th>Exhibitor</th><th class="text-right">Leads</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($topExhibitors as $i => $row)
                        <tr>
                            <td class="text-slate-400">{{ $i + 1 }}</td>
                            <td><a href="{{ route('admin.leads.index', ['exhibitor_id' => $row->id, 'event_id' => $eventId]) }}" class="text-indigo-700 hover:underline">{{ $row->name }}</a></td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($row->total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        <section class="card overflow-hidden">
            <div class="card-body flex items-center justify-between pb-0">
                <h2 class="card-title">Latest leads</h2>
                <a href="{{ route('admin.leads.index') }}" class="text-sm text-indigo-700 hover:underline">All leads →</a>
            </div>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($recent as $lead)
                    <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                        <span class="min-w-0">
                            <a href="{{ route('admin.leads.show', $lead) }}" class="font-medium text-indigo-700 hover:underline">{{ $lead->displayName() }}</a>
                            <span class="block truncate text-xs text-slate-500">{{ $lead->exhibitor?->company_name }} · {{ $lead->event?->code }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-slate-400">{{ $lead->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="px-5 py-4 text-sm text-slate-500">No leads yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
