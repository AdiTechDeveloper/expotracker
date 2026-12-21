<?php

namespace App\Http\Requests\Admin;

use App\Models\WhatsAppTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WhatsAppTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template ? $this->user()->can('update', $template) : $this->user()->can('create', WhatsAppTemplate::class);
    }

    protected function prepareForValidation(): void
    {
        // Drop unmapped placeholder rows from the editor.
        $this->merge([
            'variable_map' => array_filter((array) $this->input('variable_map', []), fn ($v) => filled($v)),
        ]);
    }

    public function rules(): array
    {
        return [
            'whatsapp_account_id' => ['required', 'integer', Rule::exists('whatsapp_accounts', 'id')],
            'name' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
            'language' => ['required', 'string', 'max:15', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
            'body_preview' => ['nullable', 'string', 'max:1024'],
            'variable_map' => ['array', 'max:10'],
            'variable_map.*' => ['string', Rule::in(array_keys(WhatsAppTemplate::FIELDS))],
            'header_config' => ['nullable', 'json', 'max:2000'],
            'button_config' => ['nullable', 'json', 'max:2000'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Use the exact template name from WhatsApp Manager: lowercase letters, numbers and underscores.',
            'language.regex' => 'Use a WhatsApp language code such as en, en_US or hi.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_keys((array) $this->input('variable_map', [])) as $key) {
                if (! ctype_digit((string) $key) || (int) $key < 1 || (int) $key > 10) {
                    $validator->errors()->add('variable_map', 'Placeholders must be numbered 1 to 10.');
                }
            }
            if ($this->filled('button_config') && ! array_is_list((array) json_decode((string) $this->input('button_config'), true))) {
                $validator->errors()->add('button_config', 'Buttons must be a JSON list, e.g. [{"sub_type":"url","index":"0","parameters":[...]}].');
            }
        }];
    }

    public function payload(): array
    {
        $map = [];
        foreach ((array) $this->validated('variable_map', []) as $n => $field) {
            $map[(string) (int) $n] = $field;
        }
        ksort($map, SORT_NUMERIC);

        return [
            'whatsapp_account_id' => (int) $this->validated('whatsapp_account_id'),
            'name' => $this->validated('name'),
            'language' => $this->validated('language'),
            'body_preview' => $this->validated('body_preview'),
            'variable_map' => $map,
            'header_config' => $this->filled('header_config') ? json_decode((string) $this->validated('header_config'), true) : null,
            'button_config' => $this->filled('button_config') ? json_decode((string) $this->validated('button_config'), true) : null,
            'is_default' => $this->boolean('is_default'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
