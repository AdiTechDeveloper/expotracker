<x-layouts.exhibitor title="Account">
    <x-page-header title="Account" />
    <section class="card card-body mb-4">
        <div class="flex items-center gap-4">
            @if ($exhibitor->logo_path)
                <img src="{{ route('media.exhibitor-logo', $exhibitor) }}" alt="" class="size-14 rounded-xl border border-slate-200 object-contain">
            @endif
            <div>
                <div class="font-semibold text-slate-900">{{ $exhibitor->company_name }}</div>
                <div class="text-sm text-slate-500">{{ $exhibitor->contact_person }}{{ $exhibitor->designation ? ', '.$exhibitor->designation : '' }}</div>
            </div>
        </div>
        <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Username</dt><dd class="font-mono">{{ $user->username }}</dd></div>
            <div><dt class="text-slate-500">Mobile</dt><dd>{{ \App\Support\Phone::display($exhibitor->mobile) }}</dd></div>
            <div><dt class="text-slate-500">Email</dt><dd>{{ $exhibitor->email ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">City</dt><dd>{{ $exhibitor->city ?: '—' }}</dd></div>
        </dl>
    </section>

    <section class="card mb-4">
        <div class="border-b border-slate-100 p-4"><h2 class="card-title">My events & stalls</h2></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($exhibitor->participations as $p)
                <li class="flex items-center justify-between p-4 text-sm">
                    <div><div class="font-medium">{{ $p->event?->name }}</div><div class="text-xs text-slate-500">{{ $p->event?->dateRange() }}</div></div>
                    <div class="text-right"><div class="font-mono">Stall {{ $p->stall_number }}</div><div class="text-xs text-slate-500">{{ $p->hall }}</div></div>
                </li>
            @empty
                <li class="p-4 text-sm text-slate-500">No events yet.</li>
            @endforelse
        </ul>
    </section>

    <div class="grid gap-2 sm:grid-cols-2">
        <a href="{{ route('security.show') }}" class="btn btn-secondary btn-lg">Password & 2FA</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary btn-lg w-full">Log out</button></form>
    </div>
</x-layouts.exhibitor>
