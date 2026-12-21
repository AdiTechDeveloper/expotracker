<?php

namespace App\Services\WhatsApp\Providers;

use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\ProviderResult;
use App\Services\WhatsApp\WhatsAppProvider;
use App\Support\Phone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Meta WhatsApp Cloud API (graph.facebook.com). */
class MetaCloudProvider implements WhatsAppProvider
{
    /** Meta error codes worth retrying (rate limits / temporary). */
    private const RETRYABLE_CODES = ['4', '80007', '130429', '131000', '131016', '131048', '131056', '133004'];

    public function send(WhatsAppAccount $account, string $to, WhatsAppTemplate $template, array $parameters): ProviderResult
    {
        if (blank($account->access_token) || blank($account->phone_number_id)) {
            return ProviderResult::failure('config', 'Access token or phone number ID is missing.');
        }

        $components = [];
        if ($header = $this->headerComponent((array) $template->header_config)) {
            $components[] = $header;
        }
        if ($parameters) {
            $components[] = ['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => $v], $parameters)];
        }
        foreach ((array) $template->button_config as $button) {
            if (is_array($button)) {
                $components[] = ['type' => 'button'] + $button;
            }
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => Phone::digits($to),
            'type' => 'template',
            'template' => array_filter([
                'name' => $template->name,
                'language' => ['code' => $template->language],
                'components' => $components ?: null,
            ]),
        ];

        try {
            $res = $this->client($account)->post($this->url($account, $account->phone_number_id.'/messages'), $payload);
        } catch (ConnectionException $e) {
            return ProviderResult::failure('connection', 'Could not reach WhatsApp: '.$e->getMessage(), true, $payload);
        }

        if ($res->successful() && $res->json('messages.0.id')) {
            return ProviderResult::success((string) $res->json('messages.0.id'), $payload);
        }

        return $this->failureFrom($res, $payload);
    }

    public function test(WhatsAppAccount $account): ProviderResult
    {
        if (blank($account->access_token) || blank($account->phone_number_id)) {
            return ProviderResult::failure('config', 'Access token or phone number ID is missing.');
        }

        try {
            $res = $this->client($account)->get($this->url($account, $account->phone_number_id), ['fields' => 'display_phone_number,verified_name,quality_rating']);
        } catch (ConnectionException $e) {
            return ProviderResult::failure('connection', 'Could not reach WhatsApp: '.$e->getMessage(), true);
        }

        if ($res->successful()) {
            return ProviderResult::success(null, info: trim(($res->json('verified_name') ?? '').' '.($res->json('display_phone_number') ?? '')).' · quality '.($res->json('quality_rating') ?? 'n/a'));
        }

        return $this->failureFrom($res, []);
    }

    private function client(WhatsAppAccount $account)
    {
        return Http::withToken($account->access_token)->acceptJson()->timeout(20);
    }

    private function url(WhatsAppAccount $account, string $path): string
    {
        $base = rtrim($account->api_base_url ?: 'https://graph.facebook.com', '/');
        $version = trim($account->api_version ?: 'v21.0', '/');

        return "{$base}/{$version}/{$path}";
    }

    private function failureFrom(Response $res, array $payload): ProviderResult
    {
        $code = (string) ($res->json('error.code') ?? $res->status());
        $message = (string) ($res->json('error.error_data.details') ?? $res->json('error.message') ?? 'WhatsApp API error '.$res->status());
        $retryable = $res->serverError() || $res->status() === 429 || in_array($code, self::RETRYABLE_CODES, true);

        return ProviderResult::failure($code, $message, $retryable, $payload);
    }

    /** @param  array<string, mixed>  $config  e.g. {"type":"image","link":"https://..."} or {"type":"text","text":"..."} */
    private function headerComponent(array $config): ?array
    {
        $type = $config['type'] ?? null;

        return match ($type) {
            'text' => ['type' => 'header', 'parameters' => [['type' => 'text', 'text' => (string) ($config['text'] ?? '')]]],
            'image', 'video', 'document' => ['type' => 'header', 'parameters' => [['type' => $type, $type => array_filter([
                'link' => $config['link'] ?? null,
                'filename' => $type === 'document' ? ($config['filename'] ?? null) : null,
            ])]]],
            default => null,
        };
    }
}
