<x-layouts.admin title="Events">
    <x-page-header title="Events" subtitle="Exhibitions and their exhibitors">
        <x-slot:actions><a href="{{ route('admin.events.create') }}" class="btn btn-primary">+ New event</a></x-slot:actions>
    </x-page-header>

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-[1fr_200px_auto]">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Search name, code or city" aria-label="Search">
        <select name="status" class="input" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\EventStatus::options() as $v => $l)
                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        @if ($events->isEmpty())
            <x-empty title="No events yet" message="Create your first exhibition to start adding exhibitors.">
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary">Create event</a>
            </x-empty>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Event</th><th>Dates</th><th>City</th><th>Status</th><th class="text-right">Exhibitors</th><th class="text-right">Leads</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($events as $event)
                        <tr>
                            <td>
                                <a href="{{ route('admin.events.show', $event) }}" class="font-semibold text-indigo-700 hover:underline">{{ $event->name }}</a>
                                <div class="font-mono text-xs text-slate-500">{{ $event->code }}</div>
                            </td>
                            <td class="whitespace-nowrap">{{ $event->dateRange() }}</td>
                            <td>{{ $event->city ?: '—' }}</td>
                            <td><x-badge :color="$event->status->color()">{{ $event->status->label() }}</x-badge></td>
                            <td class="text-right tabular-nums">{{ $event->participations_count }}</td>
                            <td class="text-right tabular-nums">{{ $event->leads_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-3">{{ $events->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
