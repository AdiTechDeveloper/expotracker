<x-layouts.admin title="Activity log">
    <x-page-header title="Activity log" subtitle="Logins, changes, exports and other important actions" />

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <select name="action" class="input" aria-label="Type">
            <option value="">All activity</option>
            @foreach ($groups as $g)<option value="{{ $g }}" @selected(request('action') === $g)>{{ \Illuminate\Support\Str::headline($g) }}</option>@endforeach
        </select>
        <select name="user_id" class="input" aria-label="User">
            <option value="">All users</option>
            @foreach ($users as $id => $name)<option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To">
        <div class="flex gap-2"><button class="btn btn-primary flex-1">Filter</button><a href="{{ route('admin.activity.index') }}" class="btn btn-ghost">Reset</a></div>
    </form>

    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <x-empty title="No activity found" />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-xs">{{ $log->created_at?->format('d M Y, h:i:s A') }}</td>
                            <td class="text-xs">{{ $log->user->name }}@if ($log->user->username)<div class="text-slate-400">{{ $log->user->username }}</div>@endif</td>
                            <td><span class="font-mono text-xs">{{ $log->action }}</span>
                                @if ($log->subject_type)<div class="text-[11px] text-slate-400">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</div>@endif</td>
                            <td class="max-w-md text-xs text-slate-600">
                                @foreach ((array) $log->properties as $k => $v)
                                    <span class="mr-1 inline-block rounded bg-slate-100 px-1.5 py-0.5">{{ $k }}: {{ is_scalar($v) || $v === null ? var_export($v, true) : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                                @endforeach
                            </td>
                            <td class="font-mono text-xs text-slate-500">{{ $log->ip }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-3">{{ $logs->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
