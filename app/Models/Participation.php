<?php

namespace App\Models;

use Database\Factories\ParticipationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** An exhibitor's stall at one event. A first-class model, not a bare pivot. */
class Participation extends Pivot
{
    /** @use HasFactory<ParticipationFactory> */
    use HasFactory;

    protected $table = 'participations';

    public $incrementing = true;

    protected $fillable = ['event_id', 'exhibitor_id', 'stall_number', 'hall', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'participation_id');
    }

    /** New leads may only be saved to an active stall at an active event of an active exhibitor. */
    public function isAcceptingLeads(): bool
    {
        return $this->is_active
            && $this->event !== null && $this->event->isActive()
            && $this->exhibitor !== null && $this->exhibitor->is_active;
    }

    public function scopeAcceptingLeads(Builder $query): void
    {
        $query->where('participations.is_active', true)
            ->whereHas('event', fn ($q) => $q->active())
            ->whereHas('exhibitor', fn ($q) => $q->active());
    }

    public function label(): string
    {
        return $this->event?->name.' · Stall '.$this->stall_number;
    }
}
