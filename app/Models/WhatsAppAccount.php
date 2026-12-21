<?php

namespace App\Models;

use App\Enums\WhatsAppProviderType;
use Database\Factories\WhatsAppAccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class WhatsAppAccount extends Model
{
    /** @use HasFactory<WhatsAppAccountFactory> */
    use HasFactory;

    protected $table = 'whatsapp_accounts';

    protected $fillable = [
        'name', 'provider', 'api_base_url', 'api_version', 'phone_number_id', 'business_account_id',
        'access_token', 'app_secret', 'webhook_verify_token', 'is_default', 'is_active', 'owner_exhibitor_id',
        'last_tested_at', 'last_test_status',
    ];

    protected $hidden = ['access_token', 'app_secret', 'webhook_verify_token'];

    protected function casts(): array
    {
        return [
            'provider' => WhatsAppProviderType::class,
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'webhook_verify_token' => 'encrypted',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WhatsAppAccount $account) {
            $account->uuid ??= (string) Str::uuid();
        });

        // Only one default account (and only a shared, non-exhibitor account can be default).
        static::saving(function (WhatsAppAccount $account) {
            if ($account->owner_exhibitor_id) {
                $account->is_default = false;
            }
        });
        static::saved(function (WhatsAppAccount $account) {
            if ($account->is_default) {
                static::query()->whereKeyNot($account->id)->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    public function templates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class, 'whatsapp_account_id');
    }

    public function defaultTemplate(): HasOne
    {
        return $this->hasOne(WhatsAppTemplate::class, 'whatsapp_account_id')->where('is_default', true)->where('is_active', true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class, 'owner_exhibitor_id')->withTrashed();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'whatsapp_account_id');
    }

    public function scopeShared(Builder $query): void
    {
        $query->whereNull('owner_exhibitor_id');
    }

    public static function default(): ?self
    {
        return static::query()->shared()->where('is_default', true)->first();
    }

    /** "••••1a2b" for display; secrets are never rendered in full. */
    public static function mask(?string $secret): string
    {
        return blank($secret) ? 'not set' : '••••'.substr($secret, -4);
    }

    public function webhookUrl(): string
    {
        return route('webhooks.whatsapp', $this->uuid);
    }
}
