@props(['name', 'label', 'checked' => false, 'hint' => null, 'value' => '1'])
@php $isChecked = (bool) old($name, $checked); @endphp
<div {{ $attributes->only('class') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex cursor-pointer items-start gap-3">
        <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($isChecked)
               {{ $attributes->except('class')->merge(['class' => 'mt-0.5 size-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500']) }}>
        <span class="text-sm">
            <span class="font-medium text-slate-800">{{ $label }}</span>
            @if ($hint)<span class="block text-xs text-slate-500">{{ $hint }}</span>@endif
        </span>
    </label>
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
