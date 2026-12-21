<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\WhatsAppMessageStatus;
use App\Models\Scopes\ExhibitorOwnedScope;
use App\Support\Phone;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no', 'participation_id', 'event_id', 'exhibitor_id', 'created_by',
        'name', 'mobile', 'email', 'company_name', 'designation', 'website', 'address', 'city',
        'enquiry_category_id', 'product_interest', 'enquiry_details', 'remarks', 'follow_up_date', 'lead_status',
        'source', 'card_image_path', 'ocr_raw_text', 'duplicate_of_id', 'voice_consent', 'whatsapp_status',
    ];

    protected $hidden = ['ocr_raw_text'];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
            'lead_status' => LeadStatus::class,
            'source' => LeadSource::class,
            'voice_consent' => 'boolean',
            'whatsapp_status' => WhatsAppMessageStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new ExhibitorOwnedScope);
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => '—']);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EnquiryCategory::class, 'enquiry_category_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'duplicate_of_id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(LeadFollowup::class)->latest();
    }

    public function voiceNotes(): HasMany
    {
        return $this->hasMany(VoiceNote::class)->latest();
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class)->latest('id');
    }

    public function latestWhatsAppMessage(): HasOne
    {
        return $this->hasOne(WhatsAppMessage::class)->latestOfMany();
    }

    public function displayMobile(): string
    {
        return Phone::display($this->mobile);
    }

    /** Visitor name, or the company when the name was left empty. */
    public function displayName(): string
    {
        return (string) ($this->name ?: ($this->company_name ?: 'Visitor'));
    }

    public function scopeOwnedBy(Builder $query, Exhibitor|int $exhibitor): void
    {
        $query->where($this->qualifyColumn('exhibitor_id'), $exhibitor instanceof Exhibitor ? $exhibitor->id : $exhibitor);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $digits = preg_replace('/\D+/', '', $term);

        $query->where(function ($q) use ($like, $digits) {
            $q->where('leads.name', 'like', $like)
                ->orWhere('leads.company_name', 'like', $like)
                ->orWhere('leads.reference_no', 'like', $like)
                ->orWhere('leads.email', 'like', $like);
            if (strlen($digits) >= 4) {
                $q->orWhere('leads.mobile', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * Shared list filters (admin + exhibitor).
     *
     * @param  array<string, mixed>  $f
     */
    public function scopeFilter(Builder $query, array $f): void
    {
        $query->search($f['q'] ?? null)
            ->when($f['event_id'] ?? null, fn ($q, $v) => $q->where('leads.event_id', $v))
            ->when($f['exhibitor_id'] ?? null, fn ($q, $v) => $q->where('leads.exhibitor_id', $v))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('leads.enquiry_category_id', $v))
            ->when(LeadSource::tryFrom((string) ($f['source'] ?? '')), fn ($q, $v) => $q->where('leads.source', $v))
            ->when(LeadStatus::tryFrom((string) ($f['status'] ?? '')), fn ($q, $v) => $q->where('leads.lead_status', $v))
            ->when(WhatsAppMessageStatus::tryFrom((string) ($f['whatsapp_status'] ?? '')), fn ($q, $v) => $q->where('leads.whatsapp_status', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('leads.created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('leads.created_at', '<=', $v));
    }
}
