<?php

namespace App\Enums;

enum WhatsAppProviderType: string
{
    use EnumHelpers;

    case MetaCloud = 'meta_cloud';
    case Mart2Meta = 'mart2meta';
    case Log = 'log';

    public function label(): string
    {
        return match ($this) {
            self::MetaCloud => 'Meta WhatsApp Cloud API',
            self::Mart2Meta => 'Mart2Meta',
            self::Log => 'Test mode (log only, nothing sent)',
        };
    }

    /** Does this provider push delivery/read statuses to our webhook? */
    public function supportsWebhook(): bool
    {
        return $this === self::MetaCloud;
    }
}
