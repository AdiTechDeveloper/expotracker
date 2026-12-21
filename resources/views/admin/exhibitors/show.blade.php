<x-layouts.admin :title="$exhibitor->company_name">
    <x-page-header :title="$exhibitor->company_name" :subtitle="$exhibitor->contact_person.($exhibitor->designation ? ', '.$exhibitor->designation : '')" :back="route('admin.exhibitors.index')">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.exhibitors.toggle', $exhibitor) }}"
                  data-confirm="{{ $exhibitor->is_active ? 'Deactivate this exhibitor? They will be logged out immediately.' : 'Activate this exhibitor?' }}">
                @csrf @method('PATCH')
                <button class="btn {{ $exhibitor->is_active ? 'btn-secondary' : 'btn-success' }}">{{ $exhibitor->is_active ? 'Deactivate' : 'Activate' }}</button>
            </form>
            <a href="{{ route('admin.exhibitors.edit', $exhibitor) }}" class="btn btn-secondary">Edit</a>
            @if (Route::has('admin.exhibitors.whatsapp.edit'))
                <a href="{{ route('admin.exhibitors.whatsapp.edit', $exhibitor) }}" class="btn btn-secondary">WhatsApp</a>
            @endif
            @if (Route::has('admin.leads.index'))
                <a href="{{ route('admin.leads.index', ['exhibitor_id' => $exhibitor->id]) }}" class="btn btn-secondary">Leads</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($credentials)
        <x-credentials :credentials="$credentials" />
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2">
            <div class="flex items-start gap-4">
                @if ($exhibitor->logo_path)
                    <img src="{{ route('media.exhibitor-logo', $exhibitor) }}" alt="" class="size-16 rounded-xl border border-slate-200 object-contain">
                @endif
                <dl class="grid flex-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Mobile</dt><dd>{{ \App\Support\Phone::display($exhibitor->mobile) }}</dd></div>
                    <div><dt class="text-slate-500">Alternate mobile</dt><dd>{{ $exhibitor->alternate_mobile ? \App\Support\Phone::display($exhibitor->alternate_mobile) : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="break-all">{{ $exhibitor->email ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Website</dt><dd class="break-all">{{ $exhibitor->website ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd>{{ collect([$exhibitor->address, $exhibitor->city, $exhibitor->state, $exhibitor->pincode])->filter()->join(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">GST</dt><dd class="font-mono">{{ $exhibitor->gst_number ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Status</dt><dd><x-badge :color="$exhibitor->is_active ? 'green' : 'red'">{{ $exhibitor->is_active ? 'Active' : 'Inactive' }}</x-badge></dd></div>
                    @if ($exhibitor->products_services)
                        <div class="sm:col-span-2"><dt class="text-slate-500">Products / services</dt><dd class="whitespace-pre-line">{{ $exhibitor->products_services }}</dd></div>
                    @endif
                    @if ($exhibitor->admin_note)
                        <div class="rounded-lg bg-slate-50 p-3 sm:col-span-2"><dt class="text-slate-500">Admin note</dt><dd class="whitespace-pre-line">{{ $exhibitor->admin_note }}</dd></div>
                    @endif
                </dl>
            </div>
        </section>

        <div class="space-y-5">
            <section class="card card-body">
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="card-title">WhatsApp</h2>
                    <a href="{{ route('admin.exhibitors.whatsapp.edit', $exhibitor) }}" class="text-sm text-indigo-700 hover:underline">Change</a>
                </div>
                <p class="text-sm text-slate-700">{{ ($exhibitor->whatsapp_mode ?? \App\Enums\WhatsAppMode::Default)->label() }}
                    @if ($exhibitor->whatsappAccount)<span class="block text-xs text-slate-500">{{ $exhibitor->whatsappAccount->name }}</span>@endif</p>
            </section>
            <section class="card card-body">
                <h2 class="card-title mb-1">Login</h2>
                @if ($login)
                    <p class="mb-4 text-sm text-slate-600">
                        Username <strong class="font-mono text-slate-900">{{ $login->username }}</strong>
                        · last login {{ $login->last_login_at?->diffForHumans() ?? 'never' }}
                    </p>
                @else
                    <p class="mb-4 text-sm text-slate-600">No login yet. Choose a username and password, then press <strong>Create login</strong>.</p>
                @endif
                <form method="POST" action="{{ route('admin.exhibitors.credentials', $exhibitor) }}" class="space-y-4"
                      @if ($login) data-confirm="Save the new password? The old password stops working immediately." @endif>
                    @csrf
                    <x-form.input name="username" label="Username" :value="$login?->username ?? $suggestedUsername" required
                                  autocapitalize="none" spellcheck="false" hint="Small letters and numbers, no spaces." />
                    <x-form.password-set name="password" :label="$login ? 'New password' : 'Password'" />
                    <x-form.checkbox name="must_change_password" label="Ask them to choose their own password at first login" :checked="false" />
                    <button class="btn btn-primary w-full">{{ $login ? 'Save new password' : 'Create login' }}</button>
                </form>
            </section>

            <section class="card card-body text-sm">
                <h2 class="card-title mb-3">Permissions</h2>
                <ul class="space-y-1.5">
                    <li class="flex justify-between"><span>Export leads</span><x-badge :color="$exhibitor->can_export ? 'green' : 'slate'">{{ $exhibitor->can_export ? 'Allowed' : 'No' }}</x-badge></li>
                    <li class="flex justify-between"><span>Delete voice notes</span><x-badge :color="$exhibitor->can_delete_voice_notes ? 'green' : 'slate'">{{ $exhibitor->can_delete_voice_notes ? 'Allowed' : 'No' }}</x-badge></li>
                    <li class="flex justify-between"><span>WhatsApp</span><x-badge>{{ $exhibitor->whatsapp_mode->label() }}</x-badge></li>
                </ul>
                <a href="{{ route('admin.exhibitors.edit', $exhibitor) }}" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline">Change permissions</a>
            </section>
        </div>
    </div>

    <section class="card mt-5">
        <div class="border-b border-slate-100 p-4"><h2 class="card-title">Events & stalls</h2></div>
        @include('admin.participations._table', ['participations' => $exhibitor->participations, 'context' => 'exhibitor'])
        <form method="POST" action="{{ route('admin.participations.store') }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-[1fr_140px_140px_auto] sm:items-end">
            @csrf
            <input type="hidden" name="exhibitor_id" value="{{ $exhibitor->id }}">
            <x-form.select name="event_id" label="Add to event" :options="$availableEvents" placeholder="Choose event…" required />
            <x-form.input name="stall_number" label="Stall no." required />
            <x-form.input name="hall" label="Hall / zone" />
            <input type="hidden" name="is_active" value="1">
            <button class="btn btn-primary">Add</button>
        </form>
    </section>
</x-layouts.admin>
