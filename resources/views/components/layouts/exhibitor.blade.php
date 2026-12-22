@props(['title' => null])
@php
    /** @var \App\Services\ExhibitorContext|null $ctx */
    $ctx = app()->bound(\App\Services\ExhibitorContext::class) ? app(\App\Services\ExhibitorContext::class) : null;
    $current = $ctx?->current();
    $participations = $ctx?->available() ?? collect();
    $tabs = [
        ['Home', 'exhibitor.dashboard', 'exhibitor.dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['New lead', 'exhibitor.leads.create', 'exhibitor.leads.create', 'M12 5v14M5 12h14'],
        ['My leads', 'exhibitor.leads.index', 'exhibitor.leads.index', 'M4 6h16M4 12h16M4 18h10'],
        ['Account', 'exhibitor.profile', 'exhibitor.profile', 'M12 12a4 4 0 100-8 4 4 0 000 8zm-7 9a7 7 0 0114 0'],
    ];
@endphp
<x-layouts.base :title="$title">
<div class="min-h-full flex-1 pb-24">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white text-slate-900 shadow-sm">
        <div class="mx-auto flex max-w-3xl items-center gap-3 px-4 py-3">
            <img src="{{ asset('expotracker_logo.png') }}" alt="{{ config('expotrack.brand') }}" class="h-auto w-16 max-w-16 shrink-0 object-contain" style="max-height: 1.5rem; width: 4rem;">
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-bold">{{ auth()->user()?->exhibitor?->company_name ?? config('expotrack.brand') }}</div>
                @if ($current)
                    <div class="truncate text-xs text-slate-500">Stall {{ $current->stall_number }}{{ $current->hall ? ' · '.$current->hall : '' }}</div>
                @endif
            </div>
            @if ($participations->count() > 0 && Route::has('exhibitor.context'))
                <form method="POST" action="{{ route('exhibitor.context') }}" class="max-w-[55%]">
                    @csrf
                    <label for="ctx" class="sr-only">Event</label>
                    <select id="ctx" name="participation_id" data-autosubmit
                            class="w-full truncate rounded-lg border-0 bg-indigo-50 py-1.5 pr-7 pl-2 text-xs font-medium text-indigo-900 focus:ring-2 focus:ring-indigo-300">
                        @foreach ($participations as $p)
                            <option value="{{ $p->id }}" class="text-slate-900" @selected($current?->id === $p->id)>{{ $p->event->name }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm btn-secondary mt-1">Switch</button></noscript>
                </form>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-3 py-4 sm:px-4">
        <x-flash />
        {{ $slot }}
    </main>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_30px_-20px_rgba(15,23,42,0.35)] backdrop-blur">
        <div class="mx-auto grid max-w-3xl grid-cols-4">
            @foreach ($tabs as [$label, $route, $pattern, $icon])
                @if (Route::has($route))
                    <a href="{{ route($route) }}" @class([
                        'flex flex-col items-center gap-0.5 py-2.5 text-xs font-medium',
                        'text-indigo-700' => request()->routeIs($pattern),
                        'text-slate-500' => ! request()->routeIs($pattern),
                    ])>
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
                        {{ $label === 'New lead' ? 'Capture' : ($label === 'My leads' ? 'My visitors' : $label) }}
                    </a>
                @endif
            @endforeach
        </div>
    </nav>
</div>
</x-layouts.base>
