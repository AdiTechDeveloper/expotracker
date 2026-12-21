<x-layouts.admin title="WhatsApp messages">
    <x-page-header title="WhatsApp" subtitle="Every thank-you message, with its status" />
    @include('admin.whatsapp._nav')

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (\App\Enums\WhatsAppMessageStatus::cases() as $s)
            <a href="{{ request()->fullUrlWithQuery(['status' => $s->value, 'page' => null]) }}">
                <x-badge :color="$s->color()">{{ $s->label() }}: {{ $counts[$s->value] ?? 0 }}</x-badge>
            </a>
        @endforeach
    </div>

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-7">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Mobile number" aria-label="Mobile number">
        <select name="status" class="input" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\WhatsAppMessageStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
        </select>
        <select name="exhibitor_id" class="input" aria-label="Exhibitor">
            <option value="">All exhibitors</option>
            @foreach ($exhibitors as $id => $name)<option value="{{ $id }}" @selected((string) request('exhibitor_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <select name="event_id" class="input" aria-label="Event">
            <option value="">All events</option>
            @foreach ($events as $id => $name)<option value="{{ $id }}" @selected((string) request('event_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <select name="account_id" class="input" aria-label="Account">
            <option value="">All accounts</option>
            @foreach ($accounts as $id => $name)<option value="{{ $id }}" @selected((string) request('account_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From date">
        <div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To date"><button class="btn btn-secondary">Filter</button></div>
    </form>

    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-empty title="No messages" message="Messages appear here as soon as leads are saved." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>When</th><th>Lead</th><th>To</th><th>Exhibitor / event</th><th>Account / template</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($messages as $m)
                        <tr>
                            <td class="whitespace-nowrap text-xs">{{ $m->created_at->format('d M, h:i A') }}</td>
                            <td>
                                @if ($m->lead)
                                    <a href="{{ route('admin.leads.show', $m->lead) }}" class="text-indigo-700 hover:underline">{{ $m->lead->displayName() }}</a>
                                    <div class="font-mono text-xs text-slate-500">{{ $m->lead->reference_no }}</div>
                                @else — @endif
                            </td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ \App\Support\Phone::display($m->to_number) }}</td>
                            <td class="text-xs">{{ $m->exhibitor?->company_name }}<div class="text-slate-500">{{ $m->event?->code }}</div></td>
                            <td class="text-xs">{{ $m->account?->name ?? '—' }}<div class="font-mono text-slate-500">{{ $m->template?->name }}</div></td>
                            <td class="max-w-xs">
                                <x-badge :color="$m->status->color()">{{ $m->status->label() }}</x-badge>
                                @if ($m->skip_reason)<div class="mt-1 text-xs text-amber-700">{{ $m->skipReasonLabel() }}</div>@endif
                                @if ($m->error_message)
                                    <details class="mt-1 text-xs text-red-700"><summary class="cursor-pointer">Error {{ $m->error_code }}</summary><p class="break-words">{{ $m->error_message }}</p></details>
                                @endif
                                @if ($m->attempts > 1)<div class="text-xs text-slate-500">{{ $m->attempts }} attempts</div>@endif
                            </td>
                            <td class="text-right">
                                @can('retry', $m)
                                    <form method="POST" action="{{ route('admin.whatsapp.messages.retry', $m) }}">@csrf<button class="btn btn-secondary btn-sm">Retry</button></form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-3">{{ $messages->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
