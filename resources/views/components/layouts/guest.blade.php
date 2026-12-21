@props(['title' => null])
<x-layouts.base :title="$title" body-class="bg-gradient-to-br from-indigo-950 via-indigo-900 to-slate-900">
    <main class="flex min-h-full flex-col items-center justify-center px-4 py-10">
        <div class="mb-6 text-center text-white">
            <div class="text-2xl font-bold tracking-tight">{{ config('expotrack.brand') }}</div>
            <div class="mt-1 text-xs tracking-[0.25em] text-indigo-200 uppercase">{{ config('expotrack.tagline') }}</div>
        </div>
        <div class="card w-full max-w-md">
            <div class="card-body sm:p-7">
                <x-flash />
                {{ $slot }}
            </div>
        </div>
    </main>
</x-layouts.base>
