<x-layouts.guest title="Confirm your password">
    <h1 class="mb-1 text-xl font-bold text-slate-900">Security check</h1>
    <p class="mb-4 text-slate-700">
        This is a sensitive action. Please enter <strong>your own login password</strong>,
        the one you used to log in as <strong class="font-mono">{{ auth()->user()->username ?? auth()->user()->email }}</strong>.
    </p>
    <p class="mb-6 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
        This is <strong>not</strong> the exhibitor's password. After confirming, you go back to the previous page,
        where you press the same button again. You will not be asked again for 15 minutes.
    </p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <x-form.input name="password" type="password" label="Your password" required autofocus autocomplete="current-password" />
        <button class="btn btn-primary btn-lg w-full">Confirm</button>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-ghost w-full">Cancel</a>
    </form>
</x-layouts.guest>
