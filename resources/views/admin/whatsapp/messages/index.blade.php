<x-layouts.admin title="WhatsApp messages">
    <x-page-header title="WhatsApp" subtitle="Every thank-you message, with its status" />
    @include('admin.whatsapp._nav')

    <section class="mb-5" aria-labelledby="message-status-heading">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="message-status-heading" class="text-sm font-semibold text-slate-900">Message status</h2>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            @foreach (\App\Enums\WhatsAppMessageStatus::cases() as $s)
                <a href="{{ request()->fullUrlWithQuery(['status' => $s->value, 'page' => null]) }}"
                   @class([
                       'flex items-center justify-between gap-2 rounded-xl border bg-white px-3.5 py-3 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                       'border-indigo-300 ring-2 ring-indigo-100' => request('status') === $s->value,
                       'border-slate-200 hover:border-slate-300' => request('status') !== $s->value,
                   ])
                   @if (request('status') === $s->value) aria-current="page" @endif>
                    <x-badge :color="$s->color()">{{ $s->label() }}</x-badge>
                    <span class="text-xl font-bold tabular-nums text-slate-900">{{ $counts[$s->value] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        <label class="block min-w-0 space-y-1.5 xl:col-span-2">
            <span class="text-xs font-semibold text-slate-600">Mobile number</span>
            <input name="q" value="{{ request('q') }}" class="input" placeholder="Search by phone" aria-label="Mobile number">
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">Status</span>
            <select name="status" class="input" aria-label="Status">
                <option value="">All statuses</option>
                @foreach (\App\Enums\WhatsAppMessageStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
            </select>
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">Exhibitor</span>
            <select name="exhibitor_id" class="input" aria-label="Exhibitor">
                <option value="">All exhibitors</option>
                @foreach ($exhibitors as $id => $name)<option value="{{ $id }}" @selected((string) request('exhibitor_id') === (string) $id)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">Event</span>
            <select name="event_id" class="input" aria-label="Event">
                <option value="">All events</option>
                @foreach ($events as $id => $name)<option value="{{ $id }}" @selected((string) request('event_id') === (string) $id)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">Account</span>
            <select name="account_id" class="input" aria-label="Account">
                <option value="">All accounts</option>
                @foreach ($accounts as $id => $name)<option value="{{ $id }}" @selected((string) request('account_id') === (string) $id)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">From</span>
            <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From date">
        </label>
        <label class="block min-w-0 space-y-1.5">
            <span class="text-xs font-semibold text-slate-600">To</span>
            <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To date">
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1 xl:col-span-2">
            <button class="btn btn-primary w-full sm:w-auto">Apply filters</button>
            @if (request()->hasAny(['q', 'status', 'exhibitor_id', 'event_id', 'account_id', 'from', 'to']))
                <a href="{{ route('admin.whatsapp.messages.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-empty title="No messages" message="Messages appear here as soon as leads are saved." />
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 class="font-semibold text-slate-900">Message history</h2>
                    <p class="text-sm text-slate-500">Latest WhatsApp delivery activity</p>
                </div>
                <span class="text-sm font-medium tabular-nums text-slate-600">
                    Showing {{ $messages->firstItem() }}–{{ $messages->lastItem() }} of {{ $messages->total() }}
                </span>
            </div>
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
