{{-- POST form carrying the current list filters. $route: export route name; $filters: active filters. --}}
<form method="POST" action="{{ route($route) }}" class="inline">
    @csrf
    @foreach ($filters as $key => $value)
        @if (filled($value) && in_array($key, \App\Services\ExportService::FILTER_KEYS, true))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach
    <button class="btn btn-secondary {{ $class ?? '' }}">Export Excel</button>
</form>
