<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageCredentials', $this->route('exhibitor'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => $this->filled('username') ? mb_strtolower(trim($this->input('username'))) : null]);
    }

    public function rules(): array
    {
        $existing = $this->route('exhibitor')->users()->first();

        return [
            'username' => ['nullable', 'string', 'min:4', 'max:60', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($existing?->id)],
            'email' => ['nullable', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($existing?->id)],
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'Username may contain lowercase letters, numbers, dots, dashes and underscores.'];
    }
}
