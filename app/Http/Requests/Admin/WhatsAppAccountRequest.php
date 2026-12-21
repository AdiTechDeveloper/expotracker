<?php

namespace App\Http\Requests\Admin;

use App\Enums\WhatsAppProviderType;
use App\Models\WhatsAppAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsAppAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('account');

        return $account ? $this->user()->can('update', $account) : $this->user()->can('create', WhatsAppAccount::class);
    }

    public function rules(): array
    {
        return self::credentialRules($this->route('account')) + [
            'name' => ['required', 'string', 'max:100'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** Shared with the exhibitor "own account" form. Secrets: blank on edit keeps the stored value. */
    public static function credentialRules(?WhatsAppAccount $existing): array
    {
        $isNew = $existing === null;

        return [
            'provider' => ['required', Rule::enum(WhatsAppProviderType::class)],
            'api_base_url' => ['nullable', 'url:https', 'max:255', 'required_if:provider,mart2meta'],
            'api_version' => ['nullable', 'string', 'max:20', 'regex:/^v\d+(\.\d+)?$/'],
            'phone_number_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/', 'required_unless:provider,log'],
            'business_account_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'access_token' => array_merge(['nullable', 'string', 'max:2000'], $isNew ? ['required_unless:provider,log'] : []),
            'app_secret' => ['nullable', 'string', 'max:255'],
            'webhook_verify_token' => ['nullable', 'string', 'min:16', 'max:255'],
        ];
    }

    /** Validated attributes without blank secrets (so they are not overwritten on edit). */
    public static function credentialPayload(array $data): array
    {
        $payload = collect($data)->only(['provider', 'api_base_url', 'api_version', 'phone_number_id', 'business_account_id'])->all();
        foreach (['access_token', 'app_secret', 'webhook_verify_token'] as $secret) {
            if (filled($data[$secret] ?? null)) {
                $payload[$secret] = trim($data[$secret]);
            }
        }

        return $payload;
    }
}
