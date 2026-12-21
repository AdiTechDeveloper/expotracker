<x-layouts.guest title="Log in">
    <h1 class="mb-1 text-xl font-bold text-slate-900">Welcome back</h1>
    <p class="mb-6 text-sm text-slate-500">Log in with your username or email.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-form.input name="login" label="Username or email" required autofocus autocomplete="username" autocapitalize="none" />
        <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
        <button class="btn btn-primary btn-lg w-full">Log in</button>
    </form>

    <div class="mt-5 text-center text-sm">
        <a href="{{ route('password.request') }}" class="font-medium text-indigo-600 hover:underline">Forgot your password?</a>
    </div>
</x-layouts.guest>
