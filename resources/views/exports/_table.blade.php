@if ($exports->isEmpty())
    <x-empty title="No exports yet" message="Use “Export Excel” on the leads list. Large exports are prepared in the background and appear here." />
@else
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Requested</th><th>By</th>@if ($showExhibitor)<th>Scope</th>@endif<th>Filters</th><th class="text-right">Rows</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($exports as $export)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $export->created_at->format('d M Y, h:i A') }}</td>
                    <td class="text-xs">{{ $export->user->name }}</td>
                    @if ($showExhibitor)<td class="text-xs">{{ $export->exhibitor?->company_name ?? 'All exhibitors' }}</td>@endif
                    <td class="text-xs text-slate-500">
                        @forelse ((array) $export->filters as $k => $v)
                            <span class="mr-1 inline-block rounded bg-slate-100 px-1.5 py-0.5">{{ \Illuminate\Support\Str::headline($k) }}: {{ is_array($v) ? implode(', ', $v) : $v }}</span>
                        @empty All leads @endforelse
                    </td>
                    <td class="text-right tabular-nums">{{ number_format((int) $export->row_count) }}</td>
                    <td>
                        <x-badge :color="$export->status->color()">{{ $export->status->label() }}</x-badge>
                        @if ($export->downloaded_at)<div class="text-[11px] text-slate-400">Downloaded {{ $export->downloaded_at->diffForHumans() }}</div>@endif
                    </td>
                    <td class="text-right">
                        @if ($export->isReady())
                            <a href="{{ route('exports.download', $export) }}" class="btn btn-primary btn-sm">Download</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 p-3">{{ $exports->links() }}</div>
@endif
