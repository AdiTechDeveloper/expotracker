<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class VoiceNoteService
{
    public function store(Lead $lead, UploadedFile $file, int $duration, User $by): mixed
    {
        return null; // implemented in phase 6
    }
}
