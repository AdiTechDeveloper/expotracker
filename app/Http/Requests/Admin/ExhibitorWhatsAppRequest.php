<?php

namespace App\Http\Requests\Admin;

use App\Enums\WhatsAppMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExhibitorWhatsAppRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageWhatsApp', $this->route('exhibitor'));
    }

    public function rules(): array
    {
        $rules = [
            'whatsapp_mode' => ['required', Rule::enum(WhatsAppMode::class)],
            'whatsapp_template_id' => ['nullable', 'integer', Rule::exists('whatsapp_templates', 'id')],
        ];

        if ($this->input('whatsapp_mode') === WhatsAppMode::Custom->value) {
            $own = $this->route('exhibitor')->ownWhatsAppAccounts()->first();
            $rules += WhatsAppAccountRequest::credentialRules($own) + [
                'is_active' => ['boolean'],
                'template_name' => [$own?->templates()->exists() ? 'nullable' : 'required', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
                'template_language' => ['nullable', 'string', 'max:15', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
            ];
        }

        return $rules;
    }
}
