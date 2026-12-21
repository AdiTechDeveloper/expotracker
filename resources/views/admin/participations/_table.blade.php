{{-- $participations, $context: 'event' | 'exhibitor' --}}
@if ($participations->isEmpty())
    <x-empty :title="$context === 'event' ? 'No exhibitors yet' : 'Not part of any event yet'"
             message="Add one below. Each participation has its own stall number." />
@else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ $context === 'event' ? 'Exhibitor' : 'Event' }}</th>
                    <th>Stall / hall</th>
                    <th class="text-right">Leads</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($participations as $p)
                <tr>
                    <td>
                        @if ($context === 'event')
                            <a href="{{ route('admin.exhibitors.show', $p->exhibitor_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $p->exhibitor?->company_name ?? '(deleted)' }}</a>
                            @if ($p->exhibitor && ! $p->exhibitor->is_active)<x-badge color="red" class="ml-1">Exhibitor inactive</x-badge>@endif
                        @else
                            <a href="{{ route('admin.events.show', $p->event_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $p->event?->name ?? '(deleted)' }}</a>
                            @if ($p->event)<div class="text-xs text-slate-500">{{ $p->event->dateRange() }} · <x-badge :color="$p->event->status->color()">{{ $p->event->status->label() }}</x-badge></div>@endif
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.participations.update', $p) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="is_active" value="{{ $p->is_active ? 1 : 0 }}">
                            <input name="stall_number" value="{{ $p->stall_number }}" class="input w-24 py-1.5" aria-label="Stall number" required>
                            <input name="hall" value="{{ $p->hall }}" class="input w-28 py-1.5" placeholder="Hall" aria-label="Hall">
                            <button class="btn btn-secondary btn-sm">Save</button>
                        </form>
                    </td>
                    <td class="text-right tabular-nums">{{ $p->leads_count ?? '—' }}</td>
                    <td><x-badge :color="$p->is_active ? 'green' : 'slate'">{{ $p->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                    <td class="text-right whitespace-nowrap">
                        <form method="POST" action="{{ route('admin.participations.toggle', $p) }}" class="inline">@csrf @method('PATCH')
                            <button class="btn btn-ghost btn-sm">{{ $p->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.participations.destroy', $p) }}" class="inline" data-confirm="Remove this exhibitor from the event?">@csrf @method('DELETE')
                            <button class="btn btn-ghost btn-sm text-red-600">Remove</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
