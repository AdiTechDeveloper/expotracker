<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsAppTemplate;

class WhatsAppTemplatePolicy
{
    public function viewAny(User $user): bool { return $user->isSuperAdmin(); }
    public function create(User $user): bool { return $user->isSuperAdmin(); }
    public function update(User $user, WhatsAppTemplate $template): bool { return $user->isSuperAdmin(); }
    public function delete(User $user, WhatsAppTemplate $template): bool { return $user->isSuperAdmin(); }
}
