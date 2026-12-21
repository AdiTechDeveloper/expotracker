<?php

namespace App\Policies;

use App\Models\Participation;
use App\Models\User;

class ParticipationPolicy
{
    public function view(User $user, Participation $participation): bool
    {
        return $user->isSuperAdmin() || $user->exhibitor_id === $participation->exhibitor_id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Participation $participation): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Participation $participation): bool
    {
        return $user->isSuperAdmin();
    }

    /** May this user save a new lead against this participation? */
    public function createLead(User $user, Participation $participation): bool
    {
        if (! $participation->isAcceptingLeads()) {
            return false;
        }

        return $user->isSuperAdmin() || $user->exhibitor_id === $participation->exhibitor_id;
    }
}
