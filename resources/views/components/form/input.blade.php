@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'placeholder' => null, 'id' => null])
@php
    $id ??= str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($dot);
    $placeholder ??= $label && ! in_array($type, ['date', 'file', 'hidden'], true)
        ? 'Enter '.\Illuminate\Support\Str::lower($label)
        : null;
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password' && $type !== 'file') value="{{ old($dot, $value) }}" @endif
           @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
           @required($required)
           {{ $attributes->except(['class', 'placeholder'])->merge(['class' => 'input'.($error ? ' input-error' : '')]) }}>
    @if ($error)<p class="field-error">{{ $error }}</p>@elseif ($hint)<p class="field-hint">{{ $hint }}</p>@endif
</div>
