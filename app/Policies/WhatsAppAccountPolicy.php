<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsAppAccount;

class WhatsAppAccountPolicy
{
    public function viewAny(User $user): bool { return $user->isSuperAdmin(); }
    public function view(User $user, WhatsAppAccount $account): bool { return $user->isSuperAdmin(); }
    public function create(User $user): bool { return $user->isSuperAdmin(); }
    public function update(User $user, WhatsAppAccount $account): bool { return $user->isSuperAdmin(); }

    public function delete(User $user, WhatsAppAccount $account): bool
    {
        return $user->isSuperAdmin() && ! $account->is_default;
    }
}
