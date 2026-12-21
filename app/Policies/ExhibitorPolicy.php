<?php

namespace App\Policies;

use App\Models\Exhibitor;
use App\Models\User;

class ExhibitorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Exhibitor $exhibitor): bool
    {
        return $user->isSuperAdmin() || $user->exhibitor_id === $exhibitor->id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Exhibitor $exhibitor): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Exhibitor $exhibitor): bool
    {
        return $user->isSuperAdmin();
    }

    public function manageCredentials(User $user, Exhibitor $exhibitor): bool
    {
        return $user->isSuperAdmin();
    }

    public function manageWhatsApp(User $user, Exhibitor $exhibitor): bool
    {
        return $user->isSuperAdmin();
    }
}
