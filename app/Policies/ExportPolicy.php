<?php

namespace App\Policies;

use App\Models\Export;
use App\Models\User;

class ExportPolicy
{
    public function download(User $user, Export $export): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Exhibitors: only exports of their own company, made by their own logins, and only while export is allowed.
        return $user->exhibitor_id !== null
            && $export->exhibitor_id === $user->exhibitor_id
            && (bool) $user->exhibitor?->can_export;
    }
}
