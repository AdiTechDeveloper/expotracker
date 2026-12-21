<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppSkipReason;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;

final class ChannelResolution
{
    public function __construct(
        public readonly ?WhatsAppAccount $account = null,
        public readonly ?WhatsAppTemplate $template = null,
        public readonly ?WhatsAppSkipReason $skipReason = null,
    ) {}

    public static function skip(WhatsAppSkipReason $reason, ?WhatsAppAccount $account = null): self
    {
        return new self($account, null, $reason);
    }

    public function shouldSend(): bool
    {
        return $this->skipReason === null && $this->account !== null && $this->template !== null;
    }
}
