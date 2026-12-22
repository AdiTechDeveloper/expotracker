@props(['title' => null])
<x-layouts.base :title="$title" body-class="bg-slate-50">
    <main class="flex flex-1 flex-col items-center justify-center px-4 py-8">
        <div class="mb-6">
            <img src="{{ asset('expotracker_logo.png') }}" alt="{{ config('expotrack.brand') }}" class="mx-auto h-auto w-56 max-w-full object-contain" style="max-height: 5rem; width: min(14rem, 80vw);">
        </div>
        <div class="card w-full max-w-md">
            <div class="card-body sm:p-7">
                <x-flash />
                {{ $slot }}
            </div>
        </div>
    </main>
</x-layouts.base>
