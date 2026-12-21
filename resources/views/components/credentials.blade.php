{{-- Login details just set by an admin. Shown once (flash). $credentials = [username, password, name?, mobile?] --}}
@props(['credentials'])
@php
    $loginUrl = route('login');
    $message = "Your ExpoTrack login\nWebsite: {$loginUrl}\nUsername: {$credentials['username']}\nPassword: {$credentials['password']}";
    $wa = ! empty($credentials['mobile']) ? 'https://wa.me/'.\App\Support\Phone::digits($credentials['mobile']).'?text='.rawurlencode($message) : null;
@endphp
<div class="mb-5 rounded-2xl border-2 border-green-300 bg-green-50 p-5">
    <div class="mb-3 text-lg font-bold text-green-900">✓ Login is ready{{ ! empty($credentials['name']) ? ' for '.$credentials['name'] : '' }}</div>
    <dl class="grid gap-3 sm:grid-cols-3">
        <div><dt class="text-sm text-green-800">Website</dt><dd class="font-mono break-all">{{ $loginUrl }}</dd></div>
        <div><dt class="text-sm text-green-800">Username</dt><dd class="font-mono text-lg font-semibold">{{ $credentials['username'] }}</dd></div>
        <div><dt class="text-sm text-green-800">Password</dt><dd class="font-mono text-lg font-semibold">{{ $credentials['password'] }}</dd></div>
    </dl>
    <div class="mt-4 flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary" data-copy="{{ $message }}">Copy login details</button>
        @if ($wa)
            <a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="btn btn-success">Send on WhatsApp</a>
        @endif
    </div>
    <p class="mt-3 text-sm text-green-800">Share these with the person now. For safety the password is not shown again; you can always set a new one here.</p>
</div>
