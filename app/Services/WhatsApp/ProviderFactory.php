<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppProviderType;
use App\Models\WhatsAppAccount;
use App\Services\WhatsApp\Providers\LogProvider;
use App\Services\WhatsApp\Providers\Mart2MetaProvider;
use App\Services\WhatsApp\Providers\MetaCloudProvider;

class ProviderFactory
{
    public function for(WhatsAppAccount $account): WhatsAppProvider
    {
        return app(match ($account->provider) {
            WhatsAppProviderType::MetaCloud => MetaCloudProvider::class,
            WhatsAppProviderType::Mart2Meta => Mart2MetaProvider::class,
            WhatsAppProviderType::Log => LogProvider::class,
        });
    }
}
