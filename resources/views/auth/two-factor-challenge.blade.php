<x-layouts.guest title="Two-factor authentication">
    <div x-data="toggle">
        <h1 class="mb-1 text-xl font-bold text-slate-900">Two-factor authentication</h1>
        <p class="mb-6 text-sm text-slate-500" x-show="!open">Enter the 6-digit code from your authenticator app.</p>
        <p class="mb-6 text-sm text-slate-500" x-show="open" x-cloak>Enter one of your emergency recovery codes.</p>

        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf
            <div x-show="!open">
                <x-form.input name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" autofocus />
            </div>
            <div x-show="open" x-cloak>
                <x-form.input name="recovery_code" label="Recovery code" autocomplete="one-time-code" />
            </div>
            <button class="btn btn-primary btn-lg w-full">Continue</button>
        </form>
        <button type="button" class="mt-4 w-full text-center text-sm font-medium text-indigo-600 hover:underline" x-on:click="toggle">
            <span x-show="!open">Use a recovery code</span><span x-show="open" x-cloak>Use an authentication code</span>
        </button>
    </div>
</x-layouts.guest>
