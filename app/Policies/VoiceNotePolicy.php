<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VoiceNote;

class VoiceNotePolicy
{
    public function view(User $user, VoiceNote $note): bool
    {
        return $user->isSuperAdmin() || ($user->exhibitor_id !== null && $note->lead?->exhibitor_id === $user->exhibitor_id);
    }

    public function delete(User $user, VoiceNote $note): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->view($user, $note) && (bool) $user->exhibitor?->can_delete_voice_notes;
    }
}
