<x-layouts.admin title="Dashboard">
    <x-page-header title="Dashboard" :subtitle="'Visitor activity from '.$from->format('d M Y').' to '.$to->format('d M Y')">
        <x-slot:actions><a href="{{ route('admin.events.create') }}" class="btn btn-primary">+ Create event</a></x-slot:actions>
    </x-page-header>

    @if ($eventId === null && $totals['total'] === 0)
        <section class="card mb-5 overflow-hidden border-indigo-100 bg-gradient-to-br from-white via-white to-indigo-50/80">
            <div class="border-b border-indigo-100/80 px-5 py-4 sm:px-6">
                <p class="text-xs font-bold tracking-[0.16em] text-indigo-600 uppercase">Quick start</p>
                <h2 class="mt-1 text-lg font-bold text-slate-900">Get your first event ready</h2>
                <p class="mt-1 text-sm text-slate-600">Follow these steps once. Your team can then start saving visitor details from their phones.</p>
            </div>
            <ol class="grid gap-px bg-slate-100 sm:grid-cols-3">
                <li class="bg-white/80 p-5">
                    <div class="mb-3 grid size-8 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">1</div>
                    <h3 class="font-semibold text-slate-900">Create an event</h3>
                    <p class="mt-1 min-h-10 text-sm text-slate-600">Add the exhibition name and dates.</p>
                    <a href="{{ route('admin.events.create') }}" class="mt-3 inline-flex text-sm font-semibold text-indigo-700 hover:text-indigo-900">Create event <span class="ml-1" aria-hidden="true">→</span></a>
                </li>
                <li class="bg-white/80 p-5">
                    <div class="mb-3 grid size-8 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">2</div>
                    <h3 class="font-semibold text-slate-900">Add a company and login</h3>
                    <p class="mt-1 min-h-10 text-sm text-slate-600">Create the company profile and its phone login in the same form.</p>
                    <a href="{{ route('admin.exhibitors.create') }}" class="mt-3 inline-flex text-sm font-semibold text-indigo-700 hover:text-indigo-900">Add company <span class="ml-1" aria-hidden="true">→</span></a>
                </li>
                <li class="bg-white/80 p-5">
                    <div class="mb-3 grid size-8 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">3</div>
                    <h3 class="font-semibold text-slate-900">Assign a stall</h3>
                    <p class="mt-1 min-h-10 text-sm text-slate-600">Open the event and add the company with its stall number.</p>
                    <a href="{{ route('admin.events.index') }}" class="mt-3 inline-flex text-sm font-semibold text-indigo-700 hover:text-indigo-900">View events <span class="ml-1" aria-hidden="true">→</span></a>
                </li>
            </ol>
        </section>
    @endif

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
