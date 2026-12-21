<?php

namespace App\Http\Requests\Admin;

use App\Models\Exhibitor;
use App\Rules\PhoneNumber;
use App\Services\ImageProcessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ExhibitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exhibitor = $this->route('exhibitor');

        return $exhibitor ? $this->user()->can('update', $exhibitor) : $this->user()->can('create', Exhibitor::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'gst_number' => $this->filled('gst_number') ? strtoupper(trim($this->input('gst_number'))) : null,
            'website' => $this->normalizeUrl($this->input('website')),
            'login_username' => $this->filled('login_username') ? mb_strtolower(trim($this->input('login_username'))) : null,
            'login_password' => $this->filled('login_password') ? trim((string) $this->input('login_password')) : null,
        ]);
    }

    public function rules(): array
    {
        // "Create login now" section of the New exhibitor form.
        $login = $this->route('exhibitor') ? [] : [
            'create_login' => ['boolean'],
            'login_username' => ['nullable', 'string', 'min:4', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'login_password' => ['required_if_accepted:create_login', 'nullable', 'string', 'max:64', Password::defaults()],
            'login_must_change' => ['boolean'],
        ];

        return $login + [
            'company_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['required', 'string', 'max:100'],
            'designation' => ['nullable', 'string', 'max:100'],
            'mobile' => ['required', 'string', 'max:20', new PhoneNumber],
            'alternate_mobile' => ['nullable', 'string', 'max:20', new PhoneNumber],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'website' => ['nullable', 'url:http,https', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'gst_number' => ['nullable', 'string', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'products_services' => ['nullable', 'string', 'max:5000'],
            'admin_note' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', ...ImageProcessor::rules(2048)],
            'is_active' => ['boolean'],
            'can_export' => ['boolean'],
            'can_delete_voice_notes' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pincode.regex' => 'Pincode must be 6 digits.',
            'login_username.regex' => 'Username may contain small letters, numbers, dot, dash and underscore (no spaces).',
            'login_username.unique' => 'This username is already taken. Please choose another one.',
            'login_password.required_if_accepted' => 'Enter a password for the login (or untick "Create login now").',
            'gst_number.regex' => 'This is not a valid GSTIN (e.g. 24ABCDE1234F1Z5).',
        ];
    }

    private function normalizeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : 'https://'.$url;
    }
}
