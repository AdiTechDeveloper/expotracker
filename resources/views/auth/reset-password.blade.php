<x-layouts.guest title="Choose a new password">
    <h1 class="mb-6 text-xl font-bold text-slate-900">Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" label="Email" :value="$request->email" required autocomplete="email" />
        <x-form.input name="password" type="password" label="New password" required autocomplete="new-password"
                      hint="At least 10 characters with upper and lower case letters, a number and a symbol." />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <button class="btn btn-primary btn-lg w-full">Reset password</button>
    </form>
</x-layouts.guest>
