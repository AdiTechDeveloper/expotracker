<x-layouts.admin :title="'WhatsApp · '.$exhibitor->company_name">
    <x-page-header :title="$exhibitor->company_name" subtitle="WhatsApp thank-you settings" :back="route('admin.exhibitors.show', $exhibitor)" />

    <div class="mb-5 rounded-xl border p-4 text-sm {{ $resolution->shouldSend() ? 'border-green-200 bg-green-50 text-green-900' : 'border-amber-300 bg-amber-50 text-amber-900' }}">
        @if ($resolution->shouldSend())
            New leads get a thank-you from <strong>{{ $resolution->account->name }}</strong> using template <strong class="font-mono">{{ $resolution->template->name }}</strong>.
        @else
            New leads will <strong>not</strong> get a message right now: {{ $resolution->skipReason->label() }}.
        @endif
    </div>

    <form method="POST" action="{{ route('admin.exhibitors.whatsapp.update', $exhibitor) }}" class="grid gap-5 lg:grid-cols-3" autocomplete="off">
        @csrf @method('PUT')
        <div class="space-y-5 lg:col-span-2">
            <section class="card card-body space-y-4">
                <fieldset>
                    <legend class="label">Sending mode</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (\App\Enums\WhatsAppMode::cases() as $mode)
                            <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-slate-200 p-3 has-checked:border-indigo-500 has-checked:bg-indigo-50">
                                <input type="radio" name="whatsapp_mode" value="{{ $mode->value }}" class="mt-0.5" @checked(old('whatsapp_mode', $exhibitor->whatsapp_mode?->value ?? 'default') === $mode->value)>
                                <span class="text-sm">
                                    <span class="font-medium text-slate-800">{{ $mode->label() }}</span>
                                    <span class="block text-xs text-slate-500">
                                        @switch($mode)
                                            @case(\App\Enums\WhatsAppMode::Default) Sent from {{ $default?->name ?? 'the default account (none set yet)' }}. @break
                                            @case(\App\Enums\WhatsAppMode::Custom) Sent from the exhibitor's own WhatsApp number (fill in below). @break
                                            @default No messages for this exhibitor.
                                        @endswitch
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('whatsapp_mode')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>

                <x-form.select name="whatsapp_template_id" label="Template override (optional)" :options="$templateOptions" :value="$exhibitor->whatsapp_template_id"
                               placeholder="Use the account's default template" hint="Must belong to the account used by the selected mode; otherwise the account default is used." />
            </section>

            <section class="card card-body">
                <h2 class="card-title">Own account <span class="text-sm font-normal text-slate-500">(only for “Own (custom) account” mode)</span></h2>
                <p class="mb-4 text-sm text-slate-500">The exhibitor's own WhatsApp Business API credentials. Secrets are stored encrypted and never shown again.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @include('admin.whatsapp.accounts._credentials', ['account' => $own])
                    <x-form.input name="template_name" label="Approved template name" :value="$own->templates?->firstWhere('is_default', true)?->name" placeholder="stall_thank_you"
                                  hint="Created with &#123;&#123;1&#125;&#125; = visitor name, &#123;&#123;2&#125;&#125; = exhibitor company. Fine-tune it under WhatsApp → Templates." />
                    <x-form.input name="template_language" label="Template language" :value="$own->templates?->firstWhere('is_default', true)?->language ?? 'en'" />
                    <x-form.checkbox name="is_active" label="Own account active" :checked="$own->is_active ?? true" class="sm:col-span-2" />
                </div>
                @if ($own->exists)
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        <a href="{{ route('admin.whatsapp.accounts.edit', $own) }}" class="btn btn-secondary btn-sm">Test / manage own account</a>
                    </div>
                @endif
            </section>

            <div class="flex justify-end"><button class="btn btn-primary">Save WhatsApp settings</button></div>
        </div>

        <aside class="card card-body h-fit">
            <h2 class="card-title mb-3">Recent messages</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recent as $m)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span class="truncate">{{ $m->lead?->displayName() ?? '—' }}<span class="block text-xs text-slate-500">{{ $m->created_at->format('d M, h:i A') }}</span></span>
                        <x-badge :color="$m->status->color()">{{ $m->status->label() }}</x-badge>
                    </li>
                @empty
                    <li class="py-2 text-slate-500">No messages yet.</li>
                @endforelse
            </ul>
            <a href="{{ route('admin.whatsapp.messages.index', ['exhibitor_id' => $exhibitor->id]) }}" class="mt-3 inline-block text-sm text-indigo-700 hover:underline">Full log →</a>
        </aside>
    </form>
</x-layouts.admin>
