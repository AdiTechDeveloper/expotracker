<?php

namespace App\Services\WhatsApp\Providers;

use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\ProviderResult;
use App\Services\WhatsApp\WhatsAppProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Test mode (the original WHATSAPP_DRIVER=log): writes to the log, sends nothing. */
class LogProvider implements WhatsAppProvider
{
    public function send(WhatsAppAccount $account, string $to, WhatsAppTemplate $template, array $parameters): ProviderResult
    {
        $payload = ['to' => $to, 'template' => $template->name, 'language' => $template->language, 'parameters' => $parameters];
        Log::info('[WhatsApp test mode] message not sent', $payload);

        return ProviderResult::success('log-'.Str::uuid(), $payload, 'Test mode: logged, not sent.');
    }

    public function test(WhatsAppAccount $account): ProviderResult
    {
        return ProviderResult::success(null, info: 'Test mode: messages are only written to the log.');
    }
}
