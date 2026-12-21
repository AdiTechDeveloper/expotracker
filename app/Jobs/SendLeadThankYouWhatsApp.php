<?php

namespace App\Jobs;

use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\ProviderResult;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Jobs\SyncJob;
use Throwable;

class SendLeadThankYouWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> 1 min, 5 min, 15 min */
    public array $backoff = [60, 300, 900];

    public function __construct(public int $messageId)
    {
        $this->afterCommit();
    }

    public function handle(WhatsAppService $whatsapp): void
    {
        $message = WhatsAppMessage::query()->withoutGlobalScopes()->find($this->messageId);
        if (! $message || $message->status !== WhatsAppMessageStatus::Queued) {
            return; // already handled (or deleted)
        }

        $result = $whatsapp->deliver($message);

        if (! $result->ok && $result->retryable) {
            // The sync driver cannot delay a retry: fail now so an admin can retry from the log.
            if ($this->attempts() >= $this->tries || $this->job instanceof SyncJob) {
                $whatsapp->markFailed($message, $result);

                return;
            }
            // Retry later without throwing, so a sync queue never turns this into an HTTP 500.
            $this->release($this->backoff[$this->attempts() - 1] ?? 900);
        }
    }

    public function failed(?Throwable $e): void
    {
        $message = WhatsAppMessage::query()->withoutGlobalScopes()->find($this->messageId);
        if ($message && $message->status === WhatsAppMessageStatus::Queued) {
            app(WhatsAppService::class)->markFailed($message, ProviderResult::failure('exception', $e ? class_basename($e).': '.$e->getMessage() : 'Job failed'));
        }
    }
}
