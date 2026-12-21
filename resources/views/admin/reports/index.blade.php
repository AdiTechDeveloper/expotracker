<x-layouts.admin title="Reports">
    <x-page-header title="Reports" subtitle="Event-wise and exhibitor-wise performance">
        <x-slot:actions>@include('exports._button', ['route' => 'admin.leads.export', 'filters' => $exportFilters])</x-slot:actions>
    </x-page-header>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_160px_160px_auto]">
        <select name="event_id" class="input" aria-label="Event">
            <option value="">All events</option>
            @foreach ($events as $id => $name)<option value="{{ $id }}" @selected($eventId === $id)>{{ $name }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ $from?->format('Y-m-d') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ $to?->format('Y-m-d') }}" class="input" aria-label="To">
        <div class="flex gap-2"><button class="btn btn-primary flex-1">Apply</button><a href="{{ route('admin.reports.index') }}" class="btn btn-ghost">Reset</a></div>
    </form>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <x-stat label="Leads" :value="number_format($totals['total'])" />
        <x-stat label="Card scans" :value="number_format($totals['scanned'])" />
        <x-stat label="Interested" :value="number_format($totals['interested'])" />
        <x-stat label="Converted" :value="number_format($totals['converted'])" />
        <x-stat label="WhatsApp sent / failed" :value="number_format($totals['wa_sent']).' / '.number_format($totals['wa_failed'])" />
    </div>

    @if ($totals['total'])
        <div class="mb-5 grid gap-5 lg:grid-cols-2">
            <section class="card card-body"><h2 class="card-title mb-3">Lead status</h2><div class="h-60"><canvas data-chart="{{ $statusChart }}" role="img" aria-label="Lead status chart"></canvas></div></section>
            <section class="card card-body"><h2 class="card-title mb-3">Enquiry categories</h2><div class="h-60"><canvas data-chart="{{ $categoryChart }}" role="img" aria-label="Category chart"></canvas></div></section>
        </div>
    @endif

    <section class="card mb-5 overflow-hidden">
        <div class="card-body pb-0"><h2 class="card-title">By event</h2></div>
        @if ($perEvent->isEmpty())
            <x-empty title="No leads for these filters" />
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Event</th><th class="text-right">Exhibitors with leads</th><th class="text-right">Leads</th><th class="text-right">Scanned</th><th class="text-right">WhatsApp sent</th><th class="text-right">WhatsApp failed</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($perEvent as $row)
                        <tr>
                            <td><a href="{{ route('admin.reports.index', ['event_id' => $row->id]) }}" class="text-indigo-700 hover:underline">{{ $row->name }}</a> <span class="font-mono text-xs text-slate-400">{{ $row->code }}</span></td>
                            <td class="text-right tabular-nums">{{ $row->exhibitors }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($row->total) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($row->scanned) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($row->wa_sent) }}</td>
                            <td class="text-right tabular-nums {{ $row->wa_failed ? 'text-red-600' : '' }}">{{ number_format($row->wa_failed) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card overflow-hidden">
        <div class="card-body pb-0"><h2 class="card-title">By exhibitor</h2></div>
        @if ($perExhibitor->isEmpty())
            <x-empty title="No leads for these filters" />
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Exhibitor</th><th class="text-right">Leads</th><th class="text-right">Scanned</th><th class="text-right">Interested</th><th class="text-right">WhatsApp sent</th><th class="text-right">Failed</th><th>Last lead</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($perExhibitor as $row)
                        <tr>
                            <td><a href="{{ route('admin.leads.index', array_filter(['exhibitor_id' => $row->id, 'event_id' => $eventId])) }}" class="text-indigo-700 hover:underline">{{ $row->name }}</a></td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($row->total) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($row->scanned) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($row->interested) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($row->wa_sent) }}</td>
                            <td class="text-right tabular-nums {{ $row->wa_failed ? 'text-red-600' : '' }}">{{ number_format($row->wa_failed) }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-500">{{ $row->last_lead_at ? \Illuminate\Support\Carbon::parse($row->last_lead_at)->format('d M Y, h:i A') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
