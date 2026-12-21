<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageCredentials', $this->route('exhibitor'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => $this->filled('username') ? mb_strtolower(trim($this->input('username'))) : null,
            'password' => $this->filled('password') ? trim((string) $this->input('password')) : null,
        ]);
    }

    public function rules(): array
    {
        $existing = $this->route('exhibitor')->users()->first();

        return [
            'username' => ['nullable', 'string', 'min:4', 'max:60', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($existing?->id)],
            'password' => ['required', 'string', 'max:64', Password::defaults()],
            'email' => ['nullable', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($existing?->id)],
            'must_change_password' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username may contain small letters, numbers, dot, dash and underscore (no spaces).',
            'username.unique' => 'This username is already taken. Please choose another one.',
        ];
    }
}
