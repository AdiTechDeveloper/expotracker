<x-layouts.admin :title="$account->name">
    <x-page-header :title="$account->name" :subtitle="$account->provider->label()" :back="route('admin.whatsapp.accounts.index')">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.whatsapp.accounts.test', $account) }}">
                @csrf <button class="btn btn-secondary">Test connection</button>
            </form>
            @can('delete', $account)
                <form method="POST" action="{{ route('admin.whatsapp.accounts.destroy', $account) }}" data-confirm="Delete this account and its templates? Past message history is kept.">
                    @csrf @method('DELETE') <button class="btn btn-danger">Delete</button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.whatsapp.accounts.update', $account) }}" class="space-y-4 lg:col-span-2" autocomplete="off">
            @csrf @method('PUT')
            @include('admin.whatsapp.accounts._form')
            <div class="flex justify-end"><button class="btn btn-primary">Save changes</button></div>
        </form>

        <div class="space-y-5">
            <section class="card card-body">
                <h2 class="card-title mb-3">Send test message</h2>
                @if ($account->templates->isEmpty())
                    <p class="text-sm text-slate-500">Add a template first.</p>
                @else
                    <form method="POST" action="{{ route('admin.whatsapp.accounts.test-message', $account) }}" class="space-y-3">
                        @csrf
                        <x-form.input name="to" label="Send to (mobile)" type="tel" required placeholder="98765 43210" />
                        <x-form.select name="template_id" label="Template" :options="$account->templates->pluck('name', 'id')->all()" :value="$account->templates->firstWhere('is_default', true)?->id" required />
                        <p class="text-xs text-slate-500">Uses sample values (e.g. “{{ \App\Models\WhatsAppTemplate::SAMPLE_VALUES['lead.name'] }}”).</p>
                        <button class="btn btn-primary w-full">Send test</button>
                    </form>
                @endif
            </section>

            <section class="card card-body">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="card-title">Templates</h2>
                    <a href="{{ route('admin.whatsapp.templates.create', ['account' => $account->id]) }}" class="btn btn-secondary btn-sm">+ Add</a>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($account->templates as $template)
                        <li class="flex items-center justify-between py-2">
                            <a href="{{ route('admin.whatsapp.templates.edit', $template) }}" class="font-mono text-indigo-700 hover:underline">{{ $template->name }}</a>
                            <span class="flex gap-1">
                                @if ($template->is_default)<x-badge color="indigo">Default</x-badge>@endif
                                @unless ($template->is_active)<x-badge color="red">Inactive</x-badge>@endunless
                            </span>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">No templates yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card card-body text-sm">
                <h2 class="card-title mb-2">Delivery status webhook</h2>
                @if ($account->provider->supportsWebhook())
                    <p class="mb-2 text-slate-600">In Meta App → WhatsApp → Configuration, set the callback URL and the verify token above, then subscribe to <code>messages</code>.</p>
                    <div class="flex items-center gap-2">
                        <code class="block flex-1 break-all rounded bg-slate-100 p-2 text-xs">{{ $account->webhookUrl() }}</code>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $account->webhookUrl() }}">Copy</button>
                    </div>
                @else
                    <p class="text-slate-600">This provider does not send delivery updates to ExpoTrack. Messages show as <strong>sent</strong> once the provider accepts them.</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
