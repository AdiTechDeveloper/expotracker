<x-layouts.guest title="Change password">
    <h1 class="mb-1 text-xl font-bold text-slate-900">{{ $forced ? 'Set your own password' : 'Change password' }}</h1>
    @if ($forced)
        <p class="mb-6 text-sm text-slate-500">Your password was created by the organiser. Please choose a new one before continuing.</p>
    @endif
    @include('auth._password-form', ['action' => route('password.change.update')])
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">@csrf
        <button class="text-sm font-medium text-slate-500 hover:underline">Log out</button>
    </form>
</x-layouts.guest>
