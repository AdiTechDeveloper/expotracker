<x-layouts.admin title="Admin users">
    <x-page-header title="Admin users" subtitle="Super admins have full access. Each admin can turn on two-factor authentication (recommended)." />

    @if ($credentials)
        <div class="mb-5 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5">
            <div class="mb-2 font-semibold text-amber-900">Login details: shown only once. Copy them now and share them securely.</div>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="text-amber-800">Username</dt><dd class="flex items-center gap-2 font-mono text-base">{{ $credentials['username'] }}
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $credentials['username'] }}">Copy</button></dd></div>
                <div><dt class="text-amber-800">Temporary password</dt><dd class="flex items-center gap-2 font-mono text-base">{{ $credentials['password'] }}
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $credentials['password'] }}">Copy</button></dd></div>
            </dl>
        </div>
    @endif
    @error('user')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>@enderror

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Admin</th><th>2FA</th><th>Last login</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            <td><span class="font-medium">{{ $user->name }}</span> @if ($user->is(auth()->user()))<x-badge color="indigo">You</x-badge>@endif
                                <div class="text-xs text-slate-500">{{ $user->username }} · {{ $user->email }}</div></td>
                            <td><x-badge :color="$user->hasTwoFactorEnabled() ? 'green' : 'amber'">{{ $user->hasTwoFactorEnabled() ? 'On' : 'Not set up' }}</x-badge></td>
                            <td class="text-xs">{{ $user->last_login_at?->format('d M Y, h:i A') ?? 'Never' }}</td>
                            <td><x-badge :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                            <td class="text-right">
                                @unless ($user->is(auth()->user()))
                                    <div class="flex justify-end gap-2">
                                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Deactivate this admin?' : 'Activate this admin?' }}">
                                            @csrf @method('PATCH')<button class="btn btn-secondary btn-sm">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete this admin permanently?">
                                            @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="card card-body h-fit space-y-4" autocomplete="off">
            @csrf
            <h2 class="card-title">Add super admin</h2>
            <x-form.input name="name" label="Full name" required />
            <x-form.input name="username" label="Username" required hint="Lowercase letters, numbers, dot, dash, underscore." />
            <x-form.input name="email" type="email" label="Email" required hint="Used for password reset." />
            <p class="text-xs text-slate-500">A strong temporary password is generated and shown once.</p>
            <button class="btn btn-primary w-full">Create admin</button>
        </form>
    </div>
</x-layouts.admin>
