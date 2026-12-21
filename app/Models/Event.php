<?php

namespace App\Models;

use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'code', 'venue', 'city', 'start_date', 'end_date', 'description',
        'logo_path', 'banner_path', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => EventStatus::class,
            'lead_sequence' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Event $event) => $event->code = strtoupper(trim((string) $event->code)));
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    public function exhibitors(): BelongsToMany
    {
        return $this->belongsToMany(Exhibitor::class, 'participations')
            ->using(Participation::class)
            ->withPivot(['id', 'stall_number', 'hall', 'is_active'])
            ->withTimestamps();
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function isActive(): bool
    {
        return $this->status === EventStatus::Active;
    }

    public function isRunningOn(?Carbon $date = null): bool
    {
        $date ??= today();

        return $date->betweenIncluded($this->start_date->startOfDay(), $this->end_date->endOfDay());
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', EventStatus::Active);
    }

    public function dateRange(): string
    {
        return $this->start_date->isSameDay($this->end_date)
            ? $this->start_date->format('d M Y')
            : $this->start_date->format('d M').' – '.$this->end_date->format('d M Y');
    }
}
