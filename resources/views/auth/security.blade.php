@php $layout = $user->isSuperAdmin() ? 'layouts.admin' : 'layouts.exhibitor'; @endphp
<x-dynamic-component :component="$layout" title="Security">
    <x-page-header title="Security" subtitle="Password and two-factor authentication" />

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card card-body">
            <h2 class="card-title mb-4">Change password</h2>
            <p class="mb-4 text-xs text-slate-500">Changing your password logs out all your other devices.</p>
            @include('auth._password-form', ['action' => route('security.password')])
        </section>

        <section class="card card-body">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title">Two-factor authentication</h2>
                @if ($enabled2fa)
                    <x-badge color="green">On</x-badge>
                @else
                    <x-badge color="{{ $twoFactorRequired ? 'red' : 'slate' }}">{{ $twoFactorRequired ? 'Required' : 'Off' }}</x-badge>
                @endif
            </div>

            @if ($enabled2fa)
                <p class="text-sm text-slate-600">Your account is protected with an authenticator app.</p>

                @if ($showRecoveryCodes)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="mb-2 text-sm font-semibold text-amber-900">Recovery codes: save them now. Each can be used once if you lose your phone.</p>
                        <ul class="grid grid-cols-2 gap-1 font-mono text-sm text-slate-800">
                            @foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('two-factor.recovery-codes') }}">@csrf
                        <button class="btn btn-secondary btn-sm">Generate new recovery codes</button>
                    </form>
                    @unless ($twoFactorRequired)
                        <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="Turn off two-factor authentication?">@csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Turn off</button>
                        </form>
                    @endunless
                </div>
            @elseif ($pending2fa)
                <p class="mb-3 text-sm text-slate-600">1. Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app.</p>
                <div class="inline-block rounded-xl border border-slate-200 bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <p class="mt-2 text-xs text-slate-500">Can't scan? Enter this key: <span class="font-mono text-slate-800">{{ decrypt($user->two_factor_secret) }}</span></p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="code" class="label">2. Enter the 6-digit code</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" class="input max-w-48" placeholder="Enter 6-digit code" required>
                        @if ($errors->confirmTwoFactorAuthentication->has('code'))
                            <p class="field-error">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</p>
                        @endif
                    </div>
                    <button class="btn btn-primary">Confirm and turn on</button>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-2">@csrf @method('DELETE')
                    <button class="text-xs text-slate-500 hover:underline">Cancel setup</button>
                </form>
            @else
                <p class="mb-4 text-sm text-slate-600">
                    Add a second step to your login using an authenticator app on your phone.
                    @if ($twoFactorRequired)<strong class="text-red-700">This is mandatory for super admins.</strong>@endif
                </p>
                <form method="POST" action="{{ route('two-factor.enable') }}">@csrf
                    <button class="btn btn-primary">Set up two-factor authentication</button>
                </form>
            @endif
        </section>
    </div>
</x-dynamic-component>
