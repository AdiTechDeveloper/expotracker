@props(['name', 'label' => null, 'value' => null, 'required' => false, 'hint' => null, 'rows' => 3, 'placeholder' => null, 'id' => null])
@php
    $id ??= $name;
    $error = $errors->first($name);
    $placeholder ??= $label ? 'Enter '.\Illuminate\Support\Str::lower($label) : null;
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif @required($required)
        {{ $attributes->except(['class', 'placeholder'])->merge(['class' => 'input'.($error ? ' input-error' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if ($error)<p class="field-error">{{ $error }}</p>@elseif ($hint)<p class="field-hint">{{ $hint }}</p>@endif
</div>
