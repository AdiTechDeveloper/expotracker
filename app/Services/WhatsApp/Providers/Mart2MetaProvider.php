<?php

namespace App\Services\WhatsApp\Providers;

use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\ProviderResult;
use App\Services\WhatsApp\WhatsAppProvider;
use App\Support\Phone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Mart2Meta BSP: POST {api_base_url} (the full ".../api/{UID}/contact/send-template" URL)
 * with a Bearer token. Ported from the original lead form, including its checks for
 * "200 OK but actually failed" responses.
 */
class Mart2MetaProvider implements WhatsAppProvider
{
    public function send(WhatsAppAccount $account, string $to, WhatsAppTemplate $template, array $parameters): ProviderResult
    {
        if (blank($account->api_base_url) || blank($account->access_token) || blank($account->phone_number_id)) {
            return ProviderResult::failure('config', 'Mart2Meta API URL, token or phone number ID is missing.');
        }

        $header = (array) $template->header_config;
        $payload = [
            'from_phone_number_id' => $account->phone_number_id,
            'phone_number' => Phone::digits($to),
            'template_name' => $template->name,
            'template_language' => $template->language,
            'template_media_type' => $header['media_type'] ?? 'simple',
            'dynamic_url_1' => $header['dynamic_url_1'] ?? '',
            'dynamic_url_2' => $header['dynamic_url_2'] ?? '',
            'dynamic_url_3' => $header['dynamic_url_3'] ?? '',
        ];
        if (! empty($header['media_url'])) {
            $payload['media_url'] = $header['media_url'];
        }
        if ($parameters) {
            // Mart2Meta format: "{value1},{value2}" (commas inside values are not allowed).
            $payload['parameters'] = implode(',', array_map(fn ($v) => '{'.str_replace([',', '{', '}'], ' ', $v).'}', $parameters));
        }

        try {
            $res = Http::withToken($account->access_token)->acceptJson()->timeout(20)->post($account->api_base_url, $payload);
        } catch (ConnectionException $e) {
            return ProviderResult::failure('connection', 'Could not reach Mart2Meta: '.$e->getMessage(), true, $payload);
        }

        $body = $res->body();
        $data = $res->json();
        $detail = fn () => (string) ($res->json('message') ?: $res->json('error.message') ?: trim(mb_substr($body, 0, 500)) ?: 'Mart2Meta API error '.$res->status());

        if (! $res->successful()) {
            return ProviderResult::failure((string) $res->status(), 'HTTP '.$res->status().': '.$detail(), $res->serverError() || $res->status() === 429, $payload);
        }

        $explicitFailure = is_array($data) && (
            ($data['result'] ?? null) === 'failed'
            || ($data['status'] ?? null) === false
            || ($data['success'] ?? null) === false
            || ($data['ok'] ?? null) === false
            || isset($data['error'])
        );
        if ($explicitFailure || preg_match('/invalid template id|sync template|reaction_code|\b(error|failed)\b/i', $body)) {
            return ProviderResult::failure('rejected', 'Mart2Meta rejected the request: '.$detail(), false, $payload);
        }

        $id = $res->json('messages.0.id') ?? $res->json('data.wamid') ?? $res->json('wamid');
        $status = $res->json('messages.0.message_status') ?? $res->json('message');

        return ProviderResult::success(is_string($id) ? $id : null, $payload, is_string($status) ? $status : 'Accepted by Mart2Meta');
    }

    public function test(WhatsAppAccount $account): ProviderResult
    {
        $missing = array_keys(array_filter([
            'API URL' => blank($account->api_base_url),
            'access token' => blank($account->access_token),
            'phone number ID' => blank($account->phone_number_id),
        ]));

        if ($missing) {
            return ProviderResult::failure('config', 'Missing: '.implode(', ', $missing).'.');
        }
        if (! filter_var($account->api_base_url, FILTER_VALIDATE_URL) || ! str_starts_with($account->api_base_url, 'https://')) {
            return ProviderResult::failure('config', 'The API URL must be a full https:// URL.');
        }

        // Mart2Meta has no credential-check endpoint we can rely on: use "Send test message" to verify delivery.
        return ProviderResult::success(null, info: 'Configuration is complete. Use "Send test message" to confirm delivery.');
    }
}
