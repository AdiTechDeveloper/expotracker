<x-layouts.admin :title="$event->name">
    <x-page-header :title="$event->name" :subtitle="$event->code.' · '.$event->dateRange().($event->city ? ' · '.$event->city : '')" :back="route('admin.events.index')">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.events.status', $event) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="input py-2" data-autosubmit>
                    @foreach (\App\Enums\EventStatus::options() as $v => $l)
                        <option value="{{ $v }}" @selected($event->status->value === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-secondary">Set</button></noscript>
            </form>
            <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-secondary">Edit</a>
            @if (Route::has('admin.leads.index'))
                <a href="{{ route('admin.leads.index', ['event_id' => $event->id]) }}" class="btn btn-secondary">Leads</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Status" :value="$event->status->label()" />
        <x-stat label="Exhibitors" :value="$stats['exhibitors']" />
        <x-stat label="Leads" :value="$stats['leads']" />
        <x-stat label="Leads today" :value="$stats['today']" />
    </div>

    @if ($event->banner_path || $event->logo_path || $event->venue || $event->description)
        <div class="card card-body mb-5 flex flex-col gap-4 sm:flex-row">
            @if ($event->logo_path)
                <img src="{{ route('media.event-image', [$event, 'logo']) }}" alt="" class="size-20 rounded-xl border border-slate-200 object-contain">
            @endif
            <div class="text-sm text-slate-600">
                @if ($event->venue)<div class="font-medium text-slate-800">{{ $event->venue }}</div>@endif
                @if ($event->description)<p class="mt-1 whitespace-pre-line">{{ $event->description }}</p>@endif
            </div>
        </div>
    @endif

    <section class="card">
        <div class="flex items-center justify-between border-b border-slate-100 p-4">
            <h2 class="card-title">Exhibitors at this event</h2>
        </div>

        @include('admin.participations._table', ['participations' => $event->participations, 'context' => 'event'])

        <form method="POST" action="{{ route('admin.participations.store') }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-[1fr_140px_140px_auto] sm:items-end">
            @csrf
            <input type="hidden" name="event_id" value="{{ $event->id }}">
            <x-form.select name="exhibitor_id" label="Add exhibitor" :options="$availableExhibitors" placeholder="Choose exhibitor…" required />
            <x-form.input name="stall_number" label="Stall no." required />
            <x-form.input name="hall" label="Hall / zone" />
            <input type="hidden" name="is_active" value="1">
            <button class="btn btn-primary">Add</button>
        </form>
    </section>
</x-layouts.admin>
