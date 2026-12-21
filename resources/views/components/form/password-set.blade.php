{{-- Password chosen by an admin for someone else: visible, pre-filled with an easy suggestion, "New" button. --}}
@props(['id' => null, 'name' => 'password', 'label' => 'Password', 'value' => null, 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers. You can type your own.'])
@php $error = $errors->first($name); $id ??= $name; @endphp
<div {{ $attributes->only('class') }} x-data="passwordField">
    <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>
    <div class="flex gap-2">
        <input id="{{ $id }}" name="{{ $name }}" type="text" x-ref="password" value="{{ old($name, $value ?? \App\Support\PasswordGenerator::readable()) }}"
               @required($required) minlength="8" maxlength="64" autocomplete="new-password" autocapitalize="none" spellcheck="false"
               class="input font-mono {{ $error ? 'input-error' : '' }}">
        <button type="button" class="btn btn-secondary shrink-0" x-on:click="generate" title="Suggest a new password">New</button>
    </div>
    @if ($error)<p class="field-error">{{ $error }}</p>@else<p class="field-hint">{{ $hint }}</p>@endif
</div>
