<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppMessageStatus;
use App\Enums\WhatsAppSkipReason;
use App\Jobs\SendLeadThankYouWhatsApp;
use App\Models\Lead;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Support\Phone;
use Illuminate\Support\Carbon;

class WhatsAppService
{
    public function __construct(
        private readonly WhatsAppChannelResolver $resolver,
        private readonly TemplateParameterBuilder $parameters,
        private readonly ProviderFactory $providers,
    ) {}

    /** Record a message row for a new lead and queue it (or record why it was skipped). */
    public function queueThankYou(Lead $lead): WhatsAppMessage
    {
        $lead->loadMissing('exhibitor');
        $resolution = $this->resolver->resolve($lead->exhibitor);

        $message = new WhatsAppMessage([
            'lead_id' => $lead->id,
            'exhibitor_id' => $lead->exhibitor_id,
            'event_id' => $lead->event_id,
            'whatsapp_account_id' => $resolution->account?->id,
            'whatsapp_template_id' => $resolution->template?->id,
            'to_number' => (string) $lead->mobile,
        ]);

        $skip = $resolution->skipReason;
        if (! $skip && ! Phone::isValid($lead->mobile)) {
            $skip = WhatsAppSkipReason::InvalidNumber;
        }

        if ($skip) {
            $message->fill(['status' => WhatsAppMessageStatus::Skipped, 'skip_reason' => $skip->value])->save();

            return $message;
        }

        $message->status = WhatsAppMessageStatus::Queued;
        $message->save();

        SendLeadThankYouWhatsApp::dispatch($message->id);

        return $message;
    }

    /**
     * Send a queued message once. Returns the provider result so the job can decide
     * whether to retry; the message row is updated either way.
     */
    public function deliver(WhatsAppMessage $message): ProviderResult
    {
        $message->loadMissing(['account', 'template', 'lead.exhibitor', 'lead.event', 'lead.participation']);

        if (! $message->account || ! $message->template || ! $message->lead) {
            $result = ProviderResult::failure('config', 'The account, template or lead for this message no longer exists.');
            $this->markFailed($message, $result);

            return $result;
        }

        $params = $this->parameters->build($message->template, $message->lead);
        $result = $this->providers->for($message->account)->send($message->account, $message->to_number, $message->template, $params);

        $message->attempts++;
        $message->request_payload = $result->payload ?: null;

        if ($result->ok) {
            $message->fill([
                'status' => WhatsAppMessageStatus::Sent,
                'provider_message_id' => $result->messageId,
                'sent_at' => now(),
                'error_code' => null,
                'error_message' => null,
                'failed_at' => null,
            ])->save();
        } else {
            $message->fill(['error_code' => $result->errorCode, 'error_message' => $result->errorMessage])->save();
            if (! $result->retryable) {
                $this->markFailed($message, $result);
            }
        }

        return $result;
    }

    public function markFailed(WhatsAppMessage $message, ?ProviderResult $result = null): void
    {
        $message->fill(array_filter([
            'status' => WhatsAppMessageStatus::Failed,
            'failed_at' => now(),
            'error_code' => $result?->errorCode,
            'error_message' => $result?->errorMessage,
        ], fn ($v) => $v !== null))->save();
    }

    /** Admin "retry": re-resolve nothing, resend with the same account/template. */
    public function retry(WhatsAppMessage $message): void
    {
        $message->fill(['status' => WhatsAppMessageStatus::Queued, 'failed_at' => null, 'error_code' => null, 'error_message' => null])->save();
        SendLeadThankYouWhatsApp::dispatch($message->id);
    }

    /** Synchronous test message from the admin panel, using sample values. */
    public function sendTest(WhatsAppAccount $account, WhatsAppTemplate $template, string $to): ProviderResult
    {
        $params = array_values(array_map(fn ($field) => WhatsAppTemplate::SAMPLE_VALUES[$field], $template->orderedMap()));

        return $this->providers->for($account)->send($account, $to, $template, $params);
    }

    public function testConnection(WhatsAppAccount $account): ProviderResult
    {
        $result = $this->providers->for($account)->test($account);
        $account->forceFill([
            'last_tested_at' => now(),
            'last_test_status' => mb_substr(($result->ok ? 'OK: '.($result->info ?? 'connected') : 'Failed: '.$result->errorMessage), 0, 255),
        ])->save();

        return $result;
    }

    /**
     * Apply a status from the Meta webhook. Idempotent: statuses never move backwards
     * (except "failed", which always wins over sent/delivered).
     */
    public function applyWebhookStatus(WhatsAppAccount $account, array $status): bool
    {
        $id = $status['id'] ?? null;
        $new = WhatsAppMessageStatus::tryFrom((string) ($status['status'] ?? ''));
        if (! $id || ! $new || ! in_array($new, [WhatsAppMessageStatus::Sent, WhatsAppMessageStatus::Delivered, WhatsAppMessageStatus::Read, WhatsAppMessageStatus::Failed], true)) {
            return false;
        }

        $message = WhatsAppMessage::query()->withoutGlobalScopes()
            ->where('whatsapp_account_id', $account->id)
            ->where('provider_message_id', $id)
            ->first();
        if (! $message) {
            return false;
        }

        $current = $message->status;
        if ($current === WhatsAppMessageStatus::Failed || $new->rank() <= $current->rank()) {
            return false;
        }

        $at = isset($status['timestamp']) && is_numeric($status['timestamp']) ? Carbon::createFromTimestamp((int) $status['timestamp']) : now();
        $message->status = $new;
        match ($new) {
            WhatsAppMessageStatus::Sent => $message->sent_at ??= $at,
            WhatsAppMessageStatus::Delivered => $message->delivered_at = $at,
            WhatsAppMessageStatus::Read => $message->read_at = $at,
            WhatsAppMessageStatus::Failed => $message->failed_at = $at,
            default => null,
        };
        if ($new === WhatsAppMessageStatus::Read) {
            $message->delivered_at ??= $at;
        }
        if ($new === WhatsAppMessageStatus::Failed) {
            $error = $status['errors'][0] ?? [];
            $message->error_code = isset($error['code']) ? (string) $error['code'] : null;
            $message->error_message = mb_substr((string) ($error['error_data']['details'] ?? $error['title'] ?? $error['message'] ?? 'Failed (reported by WhatsApp)'), 0, 1000);
        }
        $message->save();

        return true;
    }
}
