<x-layouts.admin title="Exhibitors">
    <x-page-header title="Exhibitors" subtitle="Companies taking part in your events">
        <x-slot:actions><a href="{{ route('admin.exhibitors.create') }}" class="btn btn-primary">+ New exhibitor</a></x-slot:actions>
    </x-page-header>

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-[1fr_200px_160px_auto]">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Search company, contact, mobile, city" aria-label="Search">
        <select name="event_id" class="input" aria-label="Event">
            <option value="">All events</option>
            @foreach ($events as $id => $name)<option value="{{ $id }}" @selected((string) request('event_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <select name="status" class="input" aria-label="Status">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <button class="btn btn-secondary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        @if ($exhibitors->isEmpty())
            <x-empty title="No exhibitors found" message="Create an exhibitor, then add them to one or more events.">
                <a href="{{ route('admin.exhibitors.create') }}" class="btn btn-primary">Create exhibitor</a>
            </x-empty>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Company</th><th>Contact</th><th>City</th><th class="text-right">Events</th><th class="text-right">Leads</th><th>WhatsApp</th><th>Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($exhibitors as $ex)
                        <tr>
                            <td><a href="{{ route('admin.exhibitors.show', $ex) }}" class="font-semibold text-indigo-700 hover:underline">{{ $ex->company_name }}</a></td>
                            <td>{{ $ex->contact_person }}<div class="text-xs text-slate-500">{{ \App\Support\Phone::display($ex->mobile) }}</div></td>
                            <td>{{ $ex->city ?: '—' }}</td>
                            <td class="text-right tabular-nums">{{ $ex->participations_count }}</td>
                            <td class="text-right tabular-nums">{{ $ex->leads_count }}</td>
                            <td><x-badge :color="$ex->whatsapp_mode === \App\Enums\WhatsAppMode::Disabled ? 'red' : ($ex->whatsapp_mode === \App\Enums\WhatsAppMode::Custom ? 'indigo' : 'slate')">{{ $ex->whatsapp_mode->label() }}</x-badge></td>
                            <td><x-badge :color="$ex->is_active ? 'green' : 'red'">{{ $ex->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-3">{{ $exhibitors->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
