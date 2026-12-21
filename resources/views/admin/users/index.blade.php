<x-layouts.admin title="Admin users">
    <x-page-header title="Admin users" subtitle="People who can manage everything: events, exhibitors, leads, WhatsApp and settings." />

    @if ($credentials)
        <x-credentials :credentials="$credentials" />
    @endif
    @error('user')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-red-800">{{ $message }}</div>@enderror

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @foreach ($users as $user)
                <div class="card card-body">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="text-lg font-semibold text-slate-900">{{ $user->name }}
                                @if ($user->is(auth()->user()))<x-badge color="indigo">You</x-badge>@endif
                                <x-badge :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </div>
                            <div class="text-slate-600">Username <span class="font-mono font-semibold text-slate-900">{{ $user->username }}</span> · {{ $user->email }}</div>
                            <div class="text-sm text-slate-500">Last login: {{ $user->last_login_at?->format('d M Y, h:i A') ?? 'never' }} · 2FA: {{ $user->hasTwoFactorEnabled() ? 'on' : 'off' }}</div>
                        </div>
                        @if ($user->is(auth()->user()))
                            <a href="{{ route('security.show') }}" class="btn btn-secondary btn-sm">Change my password</a>
                        @else
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Deactivate this admin? They will be logged out.' : 'Activate this admin?' }}">
                                    @csrf @method('PATCH')<button class="btn btn-secondary btn-sm">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete this admin permanently?">
                                    @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        @endif
                    </div>
                    @unless ($user->is(auth()->user()))
                        <details class="mt-3 rounded-xl border border-slate-200 p-3" @if ($errors->has('new_password') && old('_for') == $user->id) open @endif>
                            <summary class="cursor-pointer font-medium text-indigo-700">Set a new password for {{ $user->name }}</summary>
                            <form method="POST" action="{{ route('admin.users.password', $user) }}" class="mt-3 space-y-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="_for" value="{{ $user->id }}">
                                <x-form.password-set :id="'new_password_'.$user->id" name="new_password" label="New password" :value="old('_for') == $user->id ? null : \App\Support\PasswordGenerator::readable()" />
                                <button class="btn btn-primary">Save new password</button>
                            </form>
                        </details>
                    @endunless
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="card card-body h-fit space-y-4" autocomplete="off">
            @csrf
            <h2 class="card-title">Add an admin</h2>
            <x-form.input name="name" label="Full name" required />
            <x-form.input name="username" label="Username" required autocapitalize="none" spellcheck="false" hint="Used to log in. Small letters and numbers, no spaces." />
            <x-form.input name="email" type="email" label="Email" required hint="Can also be used to log in." />
            <x-form.password-set name="password" label="Password" />
            <x-form.checkbox name="must_change_password" label="Ask them to choose their own password at first login" :checked="false" />
            <button class="btn btn-primary w-full">Create admin</button>
        </form>
    </div>
</x-layouts.admin>
