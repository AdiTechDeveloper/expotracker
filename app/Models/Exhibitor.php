<?php

namespace App\Models;

use App\Enums\WhatsAppMode;
use Database\Factories\ExhibitorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exhibitor extends Model
{
    /** @use HasFactory<ExhibitorFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_name', 'contact_person', 'designation', 'mobile', 'alternate_mobile', 'email', 'website',
        'address', 'city', 'state', 'pincode', 'gst_number', 'logo_path', 'products_services', 'admin_note',
        'is_active', 'can_export', 'can_delete_voice_notes',
        'whatsapp_mode', 'whatsapp_account_id', 'whatsapp_template_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'can_export' => 'boolean',
            'can_delete_voice_notes' => 'boolean',
            'whatsapp_mode' => WhatsAppMode::class,
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'participations')
            ->using(Participation::class)
            ->withPivot(['id', 'stall_number', 'hall', 'is_active'])
            ->withTimestamps();
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class, 'whatsapp_account_id');
    }

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'whatsapp_template_id');
    }

    /** The WhatsApp accounts that belong to this exhibitor (custom integrations). */
    public function ownWhatsAppAccounts(): HasMany
    {
        return $this->hasMany(WhatsAppAccount::class, 'owner_exhibitor_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }
        $like = '%'.addcslashes(trim($term), '%_\\').'%';
        $query->where(fn ($q) => $q->where('company_name', 'like', $like)
            ->orWhere('contact_person', 'like', $like)
            ->orWhere('mobile', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhere('city', 'like', $like));
    }
}
