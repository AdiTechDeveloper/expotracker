<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->exhibitor_id !== null
            && $event->participations()->where('exhibitor_id', $user->exhibitor_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isSuperAdmin();
    }
}
