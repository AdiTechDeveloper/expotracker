@props(['title' => null])
@php
    $navGroups = [
        'Daily work' => [
            ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'M3 3v18h18M8 17V9m5 8V5m5 12v-6'],
            ['Events', 'admin.events.index', 'admin.events.*', 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z'],
            ['Companies', 'admin.exhibitors.index', 'admin.exhibitors.*', 'M3 21h18M5 21V7l7-4v18m7 0V11l-7-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01'],
            ['Visitor leads', 'admin.leads.index', 'admin.leads.*', 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
            ['Reports', 'admin.reports.index', 'admin.reports.*', 'M3 3v18h18M7 14l4-4 4 4 6-7'],
            ['Download Excel', 'admin.exports.index', 'admin.exports.*', 'M12 3v12m0 0l-4-4m4 4l4-4M4 17v3h16v-3'],
        ],
        'Messages' => [
            ['WhatsApp accounts', 'admin.whatsapp.accounts.index', 'admin.whatsapp.accounts.*', 'M3 5h18v14H3zM3 7l9 6 9-6'],
            ['Message templates', 'admin.whatsapp.templates.index', 'admin.whatsapp.templates.*', 'M8 3h8l5 5v13H3V3h5m8 0v5h5M7 13h10M7 17h10'],
            ['Message history', 'admin.whatsapp.messages.index', 'admin.whatsapp.messages.*', 'M21 11.5a8.5 8.5 0 01-12.8 7.3L3 20l1.2-4.2A8.5 8.5 0 1121 11.5zM8 10h.01M12 10h.01M16 10h.01'],
        ],
        'Setup & access' => [
            ['Visitor interests', 'admin.categories.index', 'admin.categories.*', 'M20.6 13.4L13 21l-9-9V4h8l8.6 9.4zM8 8h.01'],
            ['Settings', 'admin.settings.edit', 'admin.settings.*', 'M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3M2 14h4m4-6h4m4 8h4'],
            ['Activity history', 'admin.activity.index', 'admin.activity.*', 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Admin users', 'admin.users.index', 'admin.users.*', 'M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm10 10v-2a4 4 0 00-3-3.9m-1-12a4 4 0 010 7.8'],
        ],
    ];
@endphp
<x-layouts.base :title="$title">
<div x-data="adminSidebar" class="min-h-full flex-1">
    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm lg:hidden">
        <button type="button" class="btn btn-ghost -ml-2 px-2 text-slate-700 hover:bg-slate-100" x-on:click="toggle" aria-label="Menu">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <img src="{{ asset('expotracker_logo.png') }}" alt="{{ config('expotrack.brand') }}" class="h-auto w-36 object-contain" style="max-height: 2.25rem; width: 9rem;">
        <span class="w-8"></span>
    </header>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out"
           x-bind:class="asideClass">
        <div class="flex items-center justify-between gap-2 px-4 py-5">
            <div class="flex min-w-0 items-center gap-3">
                <span x-show="collapsed" x-cloak class="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-600 text-sm font-bold text-white">ET</span>
                <div x-show="!collapsed" x-cloak class="min-w-0">
                    <img src="{{ asset('expotracker_logo.png') }}" alt="{{ config('expotrack.brand') }}" class="h-auto w-40 max-w-full object-contain" style="max-height: 2.5rem; width: 10rem;">
                    <div class="mt-0.5 text-xs tracking-[0.2em] text-indigo-600 uppercase">Super Admin</div>
                </div>
            </div>
            <button type="button" class="hidden size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 lg:inline-flex"
                    x-on:click="hideSidebar" aria-label="Hide sidebar" title="Hide sidebar">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
        </div>
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-4" aria-label="Admin navigation">
            @foreach ($navGroups as $group => $items)
                <div>
                    <h2 x-show="!collapsed" x-cloak class="mb-1 px-3 text-[0.7rem] font-semibold tracking-[0.16em] text-slate-500 uppercase">{{ $group }}</h2>
                    <div class="space-y-0.5">
                        @foreach ($items as [$label, $route, $pattern, $icon])
                            @if (Route::has($route))
                                <a href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}"
                                   @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)])
                                   x-bind:class="collapsed ? 'justify-center px-0' : ''">
                                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                    <span x-show="!collapsed" x-cloak>{{ $label }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-slate-200 p-3 text-sm text-slate-600">
            <div x-show="!collapsed" x-cloak class="truncate px-3 pb-2 font-medium text-slate-900">{{ auth()->user()?->name }}</div>
            @if (Route::has('security.show'))
                <a href="{{ route('security.show') }}" class="nav-link" title="Security & password" aria-label="Security & password"
                   x-bind:class="collapsed ? 'justify-center px-0' : ''">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4"/></svg>
                    <span x-show="!collapsed" x-cloak>Security &amp; password</span>
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="nav-link w-full" title="Log out" aria-label="Log out"
                        x-bind:class="collapsed ? 'justify-center px-0' : ''">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6"/></svg>
                    <span x-show="!collapsed" x-cloak>Log out</span>
                </button>
            </form>
        </div>
    </aside>
    <button type="button" x-show="collapsed" x-cloak x-on:click="showSidebar"
            class="fixed top-4 left-4 z-40 grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-md transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500"
            aria-label="Show sidebar" title="Show sidebar">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" x-show="open" x-cloak x-on:click="close"></div>

    <main class="transition-[padding] duration-200 ease-out" x-bind:class="contentClass">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</div>
</x-layouts.base>
