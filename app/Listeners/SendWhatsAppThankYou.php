<?php

namespace App\Listeners;

use App\Events\LeadRegistered;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWhatsAppThankYou
{
    public function __construct(private readonly WhatsAppService $whatsapp) {}

    public function handle(LeadRegistered $event): void
    {
        try {
            $this->whatsapp->queueThankYou($event->lead);
        } catch (Throwable $e) {
            // Never let WhatsApp break lead capture.
            Log::error('WhatsApp thank-you could not be queued', ['lead_id' => $event->lead->id, 'error' => $e->getMessage()]);
        }
    }
}
