<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->exhibitor_id !== null;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->isSuperAdmin() || ($user->exhibitor_id !== null && $user->exhibitor_id === $lead->exhibitor_id);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->view($user, $lead);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->isSuperAdmin();
    }

    public function export(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->exhibitor_id !== null && (bool) $user->exhibitor?->can_export;
    }
}
