<?php

namespace App\Models;

use App\Enums\WhatsAppMessageStatus;
use App\Models\Scopes\ExhibitorOwnedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'lead_id', 'exhibitor_id', 'event_id', 'whatsapp_account_id', 'whatsapp_template_id', 'to_number',
        'request_payload', 'provider_message_id', 'status', 'skip_reason', 'error_code', 'error_message',
        'attempts', 'sent_at', 'delivered_at', 'read_at', 'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => WhatsAppMessageStatus::class,
            'request_payload' => 'array',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new ExhibitorOwnedScope);

        // Keep the denormalised status on the lead in sync (list filters, exports).
        static::saved(function (WhatsAppMessage $message) {
            if ($message->lead_id && ($message->wasRecentlyCreated || $message->wasChanged('status'))) {
                Lead::query()->withoutGlobalScopes()->whereKey($message->lead_id)->update(['whatsapp_status' => $message->status->value]);
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class)->withTrashed();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class, 'whatsapp_account_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'whatsapp_template_id');
    }

    public function skipReasonLabel(): ?string
    {
        return $this->skip_reason ? \Illuminate\Support\Str::headline($this->skip_reason) : null;
    }
}
