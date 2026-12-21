<?php

namespace App\Http\Requests\Admin;

use App\Models\Exhibitor;
use App\Rules\PhoneNumber;
use App\Services\ImageProcessor;
use Illuminate\Foundation\Http\FormRequest;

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
        ]);
    }

    public function rules(): array
    {
        return [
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
