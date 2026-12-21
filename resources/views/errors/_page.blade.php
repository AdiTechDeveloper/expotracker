<x-layouts.guest :title="$heading">
    <div class="text-center">
        <div class="text-5xl font-bold text-indigo-600">{{ $code }}</div>
        <h1 class="mt-2 text-lg font-semibold text-slate-900">{{ $heading }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url('/') }}" class="btn btn-primary">Go to home</a>
        </div>
    </div>
</x-layouts.guest>
