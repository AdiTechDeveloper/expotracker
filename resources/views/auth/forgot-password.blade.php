<x-layouts.guest title="Forgot password">
    <h1 class="mb-1 text-xl font-bold text-slate-900">Reset your password</h1>
    <p class="mb-6 text-sm text-slate-500">Enter your account email. If it matches an account, we'll send a reset link. Exhibitors without an email can ask the organiser to reset their password.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-form.input name="email" type="email" label="Email" required autofocus autocomplete="email" />
        <button class="btn btn-primary btn-lg w-full">Email reset link</button>
    </form>
    <div class="mt-5 text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:underline">Back to log in</a></div>
</x-layouts.guest>
