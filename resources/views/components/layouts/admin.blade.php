@props(['title' => null])
@php
    $nav = [
        ['Dashboard', 'admin.dashboard', 'admin.dashboard'],
        ['Events', 'admin.events.index', 'admin.events.*'],
        ['Exhibitors', 'admin.exhibitors.index', 'admin.exhibitors.*'],
        ['Leads', 'admin.leads.index', 'admin.leads.*'],
        ['Reports', 'admin.reports.index', 'admin.reports.*'],
        ['Exports', 'admin.exports.index', 'admin.exports.*'],
        ['WhatsApp accounts', 'admin.whatsapp.accounts.index', 'admin.whatsapp.accounts.*'],
        ['WhatsApp templates', 'admin.whatsapp.templates.index', 'admin.whatsapp.templates.*'],
        ['WhatsApp messages', 'admin.whatsapp.messages.index', 'admin.whatsapp.messages.*'],
        ['Enquiry categories', 'admin.categories.index', 'admin.categories.*'],
        ['Settings', 'admin.settings.edit', 'admin.settings.*'],
        ['Activity log', 'admin.activity.index', 'admin.activity.*'],
        ['Admin users', 'admin.users.index', 'admin.users.*'],
    ];
@endphp
<x-layouts.base :title="$title">
<div x-data="toggle" class="min-h-full">
    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center justify-between bg-indigo-950 px-4 py-3 text-white lg:hidden">
        <button type="button" class="btn btn-ghost -ml-2 px-2 text-white hover:bg-white/10" x-on:click="toggle" aria-label="Menu">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="font-bold">{{ config('expotrack.brand') }}</span>
        <span class="w-8"></span>
    </header>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-indigo-950 transition-transform lg:translate-x-0"
           x-bind:class="open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="px-5 py-5">
            <div class="text-lg font-bold text-white">{{ config('expotrack.brand') }}</div>
            <div class="text-[10px] tracking-[0.2em] text-indigo-300 uppercase">Super Admin</div>
        </div>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-4">
            @foreach ($nav as [$label, $route, $pattern])
                @if (Route::has($route))
                    <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)])>{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3 text-sm text-indigo-200">
            <div class="truncate px-3 pb-2 font-medium text-white">{{ auth()->user()?->name }}</div>
            @if (Route::has('security.show'))
                <a href="{{ route('security.show') }}" class="nav-link">Security & password</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="nav-link w-full">Log out</button>
            </form>
        </div>
    </aside>
    <div class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" x-show="open" x-cloak x-on:click="close"></div>

    <main class="lg:pl-64">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</div>
</x-layouts.base>
