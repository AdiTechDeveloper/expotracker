<?php

namespace App\Policies;

use App\Enums\WhatsAppMessageStatus;
use App\Models\User;
use App\Models\WhatsAppMessage;

class WhatsAppMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, WhatsAppMessage $message): bool
    {
        return $user->isSuperAdmin() || ($user->exhibitor_id !== null && $user->exhibitor_id === $message->exhibitor_id);
    }

    public function retry(User $user, WhatsAppMessage $message): bool
    {
        return $user->isSuperAdmin()
            && in_array($message->status, [WhatsAppMessageStatus::Failed, WhatsAppMessageStatus::Skipped], true)
            && $message->lead_id !== null;
    }
}
