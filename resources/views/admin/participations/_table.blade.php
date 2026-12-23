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
                        @php
                            $errorTarget = (int) old('_for', 0) === $p->id;
                            $stallError = $errorTarget ? $errors->first('stall_number') : null;
                            $hallError = $errorTarget ? $errors->first('hall') : null;
                        @endphp
                        <form method="POST" action="{{ route('admin.participations.update', $p) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="_for" value="{{ $p->id }}">
                            <input type="hidden" name="is_active" value="{{ $p->is_active ? 1 : 0 }}">
                            <div>
                                <input name="stall_number" value="{{ $errorTarget ? old('stall_number', $p->stall_number) : $p->stall_number }}" class="input w-24 py-1.5 {{ $stallError ? 'input-error' : '' }}" aria-label="Stall number" maxlength="30" required>
                                @if ($stallError)<p class="field-error">{{ $stallError }}</p>@endif
                            </div>
                            <div>
                                <input name="hall" value="{{ $errorTarget ? old('hall', $p->hall) : $p->hall }}" class="input w-28 py-1.5 {{ $hallError ? 'input-error' : '' }}" placeholder="Hall" aria-label="Hall" maxlength="60">
                                @if ($hallError)<p class="field-error">{{ $hallError }}</p>@endif
                            </div>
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
