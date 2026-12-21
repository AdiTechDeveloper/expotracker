@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'id' => null])
@php
    $id ??= str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($dot);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password' && $type !== 'file') value="{{ old($dot, $value) }}" @endif
           @required($required)
           {{ $attributes->except('class')->merge(['class' => 'input'.($error ? ' input-error' : '')]) }}>
    @if ($error)<p class="field-error">{{ $error }}</p>@elseif ($hint)<p class="field-hint">{{ $hint }}</p>@endif
</div>
