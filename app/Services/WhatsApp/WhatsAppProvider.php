<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;

interface WhatsAppProvider
{
    /**
     * Send an approved template message.
     *
     * @param  string  $to  E.164 number
     * @param  list<string>  $parameters  body parameters in placeholder order ({{1}}, {{2}}, ...)
     */
    public function send(WhatsAppAccount $account, string $to, WhatsAppTemplate $template, array $parameters): ProviderResult;

    /** Check credentials/configuration without sending a message. */
    public function test(WhatsAppAccount $account): ProviderResult;
}
