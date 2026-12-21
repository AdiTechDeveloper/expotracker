@props(['color' => 'slate'])
@php
    $classes = [
        'slate' => 'bg-slate-100 text-slate-700',
        'green' => 'bg-green-100 text-green-800',
        'blue' => 'bg-blue-100 text-blue-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'red' => 'bg-red-100 text-red-800',
    ][$color] ?? 'bg-slate-100 text-slate-700';
@endphp
<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>{{ $slot }}</span>
