<x-layouts.admin title="WhatsApp accounts">
    <x-page-header title="WhatsApp" subtitle="Automatic thank-you messages after every lead">
        <x-slot:actions><a href="{{ route('admin.whatsapp.accounts.create') }}" class="btn btn-primary">+ New account</a></x-slot:actions>
    </x-page-header>
    @include('admin.whatsapp._nav')

    @unless ($globalEnabled)
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            WhatsApp sending is <strong>switched off globally</strong>. New leads are saved, and their messages are recorded as skipped.
            @if (Route::has('admin.settings.edit'))<a href="{{ route('admin.settings.edit') }}" class="font-semibold underline">Change in Settings</a>@endif
        </div>
    @endunless

    <div class="card overflow-hidden">
        @if ($accounts->isEmpty())
            <x-empty title="No WhatsApp accounts" message="Add the default account (for example your Mart2Meta number) to start sending thank-you messages.">
                <a href="{{ route('admin.whatsapp.accounts.create') }}" class="btn btn-primary">Add account</a>
            </x-empty>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Account</th><th>Provider</th><th>Default template</th><th>Last test</th><th class="text-right">Messages</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($accounts as $account)
                        <tr>
                            <td>
                                <a href="{{ route('admin.whatsapp.accounts.edit', $account) }}" class="font-semibold text-indigo-700 hover:underline">{{ $account->name }}</a>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($account->is_default)<x-badge color="indigo">Default</x-badge>@endif
                                    @if ($account->owner)<x-badge>Own account: {{ $account->owner->company_name }}</x-badge>@endif
                                    @unless ($account->is_active)<x-badge color="red">Inactive</x-badge>@endunless
                                </div>
                            </td>
                            <td>{{ $account->provider->label() }}</td>
                            <td>{{ $account->defaultTemplate?->name ?? '—' }} <span class="text-xs text-slate-500">({{ $account->templates_count }} total)</span></td>
                            <td class="text-xs text-slate-600">
                                @if ($account->last_tested_at)
                                    {{ $account->last_test_status }}<div class="text-slate-400">{{ $account->last_tested_at->diffForHumans() }}</div>
                                @else — @endif
                            </td>
                            <td class="text-right tabular-nums">{{ $account->messages_count }} @if ($account->failed_count)<span class="text-xs text-red-600">({{ $account->failed_count }} failed)</span>@endif</td>
                            <td class="text-right"><a href="{{ route('admin.whatsapp.accounts.edit', $account) }}" class="btn btn-secondary btn-sm">Manage</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
