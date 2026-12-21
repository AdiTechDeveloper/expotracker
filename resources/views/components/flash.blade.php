@php
    // Fortify returns status slugs; translate the ones we use into sentences.
    $known = [
        'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app, then enter the code to confirm.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is now on.',
        'two-factor-authentication-disabled' => 'Two-factor authentication has been turned off.',
        'recovery-codes-generated' => 'New recovery codes generated. Store them somewhere safe.',
        'password-updated' => 'Password updated.',
    ];
    $messages = array_filter([
        'green' => session('status') ?? session('success'),
        'red' => session('error'),
        'amber' => session('warning'),
    ], fn ($m) => is_string($m) && $m !== '');
@endphp
@foreach ($messages as $color => $message)
    <div @class([
        'mb-4 rounded-xl border px-4 py-3 text-sm',
        'border-green-200 bg-green-50 text-green-800' => $color === 'green',
        'border-red-200 bg-red-50 text-red-800' => $color === 'red',
        'border-amber-200 bg-amber-50 text-amber-800' => $color === 'amber',
    ]) role="status">{{ $known[$message] ?? $message }}</div>
@endforeach
