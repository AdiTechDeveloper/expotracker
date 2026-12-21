<x-layouts.admin title="Leads">
    <x-page-header title="Leads" :subtitle="number_format($leads->total()).' found'">
        <x-slot:actions>
            @if (Route::has('admin.leads.export'))
                <a href="{{ route('admin.leads.export', request()->query()) }}" class="btn btn-secondary">Export Excel</a>
            @endif
            <a href="{{ route('admin.leads.create') }}" class="btn btn-primary">+ Register lead</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input name="q" value="{{ $filters['q'] ?? '' }}" class="input lg:col-span-2" placeholder="Name, mobile, company or reference no" aria-label="Search">
        <select name="event_id" class="input" aria-label="Event"><option value="">All events</option>
            @foreach ($events as $id => $n)<option value="{{ $id }}" @selected((string) ($filters['event_id'] ?? '') === (string) $id)>{{ $n }}</option>@endforeach</select>
        <select name="exhibitor_id" class="input" aria-label="Exhibitor"><option value="">All exhibitors</option>
            @foreach ($exhibitors as $id => $n)<option value="{{ $id }}" @selected((string) ($filters['exhibitor_id'] ?? '') === (string) $id)>{{ $n }}</option>@endforeach</select>
        <select name="category_id" class="input" aria-label="Category"><option value="">All categories</option>
            @foreach ($categories as $id => $n)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $n }}</option>@endforeach</select>
        <select name="source" class="input" aria-label="Source"><option value="">Any source</option>
            @foreach (\App\Enums\LeadSource::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['source'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
        <select name="status" class="input" aria-label="Lead status"><option value="">Any lead status</option>
            @foreach (\App\Enums\LeadStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
        <select name="whatsapp_status" class="input" aria-label="WhatsApp status"><option value="">Any WhatsApp status</option>
            @foreach (\App\Enums\WhatsAppMessageStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['whatsapp_status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input" aria-label="To">
        <div class="flex gap-2"><button class="btn btn-primary flex-1">Filter</button><a href="{{ route('admin.leads.index') }}" class="btn btn-ghost">Reset</a></div>
    </form>

    <div class="card overflow-hidden">
        @if ($leads->isEmpty())
            <x-empty title="No leads found" message="Try different filters, or register a lead." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Visitor</th><th>Event / exhibitor</th><th>Source</th><th>Status</th><th>WhatsApp</th><th>Saved</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($leads as $lead)
                        <tr>
                            <td>
                                <a href="{{ route('admin.leads.show', $lead) }}" class="font-semibold text-indigo-700 hover:underline">{{ $lead->name }}</a>
                                <div class="text-xs text-slate-500">{{ $lead->company_name }} · {{ $lead->displayMobile() }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $lead->reference_no }}</div>
                            </td>
                            <td>{{ $lead->event?->name }}<div class="text-xs text-slate-500">{{ $lead->exhibitor?->company_name }} · Stall {{ $lead->participation?->stall_number }}</div></td>
                            <td>{{ $lead->source->label() }}</td>
                            <td><x-badge :color="$lead->lead_status->color()">{{ $lead->lead_status->label() }}</x-badge></td>
                            <td>@if ($lead->whatsapp_status)<x-badge :color="$lead->whatsapp_status->color()">{{ $lead->whatsapp_status->label() }}</x-badge>@else — @endif</td>
                            <td class="whitespace-nowrap text-xs">{{ $lead->created_at->format('d M Y') }}<div class="text-slate-400">{{ $lead->created_at->format('h:i A') }}</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-3">{{ $leads->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
