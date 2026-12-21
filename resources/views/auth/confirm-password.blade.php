<x-layouts.guest title="Confirm password">
    <h1 class="mb-1 text-xl font-bold text-slate-900">Confirm your password</h1>
    <p class="mb-6 text-sm text-slate-500">This is a sensitive action. Please confirm your password to continue.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <x-form.input name="password" type="password" label="Password" required autofocus autocomplete="current-password" />
        <button class="btn btn-primary btn-lg w-full">Confirm</button>
    </form>
</x-layouts.guest>
