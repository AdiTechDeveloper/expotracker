@props(['label', 'value', 'hint' => null])
<div class="card card-body">
    <div class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $value }}</div>
    @if ($hint)<div class="mt-0.5 text-xs text-slate-500">{{ $hint }}</div>@endif
</div>
