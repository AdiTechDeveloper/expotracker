<?php

namespace App\Services;

use App\Models\Participation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * The event (participation) an exhibitor is currently working in. Chosen with the
 * header switcher; defaults to the event running today.
 */
class ExhibitorContext
{
    private const SESSION_KEY = 'exhibitor.participation_id';

    private ?Collection $available = null;

    /** @return Collection<int, Participation> */
    public function available(): Collection
    {
        if ($this->available !== null) {
            return $this->available;
        }

        $user = Auth::user();
        if (! $user instanceof User || ! $user->isExhibitor() || ! $user->exhibitor_id) {
            return $this->available = collect();
        }

        return $this->available = Participation::query()
            ->where('exhibitor_id', $user->exhibitor_id)
            ->where('is_active', true)
            ->whereHas('event')
            ->with('event')
            ->get()
            ->sortByDesc(fn (Participation $p) => $p->event->start_date)
            ->values();
    }

    public function current(): ?Participation
    {
        $available = $this->available();
        if ($available->isEmpty()) {
            return null;
        }

        $chosen = $available->firstWhere('id', (int) session(self::SESSION_KEY));
        if ($chosen) {
            return $chosen;
        }

        return $available->first(fn (Participation $p) => $p->event->isActive() && $p->event->isRunningOn())
            ?? $available->first(fn (Participation $p) => $p->event->isActive())
            ?? $available->first();
    }

    public function switchTo(int $participationId): bool
    {
        if (! $this->available()->contains('id', $participationId)) {
            return false;
        }
        session([self::SESSION_KEY => $participationId]);

        return true;
    }
}
