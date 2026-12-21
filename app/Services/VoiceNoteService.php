<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\VoiceNote;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class VoiceNoteService
{
    /** Allowed (sniffed) MIME types => stored file extension. */
    public const MIME_EXTENSIONS = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
        'audio/mp4' => 'm4a',
        'video/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/m4a' => 'm4a',
        'audio/aac' => 'aac',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/vnd.wave' => 'wav',
    ];

    /** Validation rules for one uploaded voice note (real MIME sniffing + extension + size). */
    public static function fileRules(): array
    {
        return [
            'file',
            'max:'.(int) settings('voice.max_kb'),
            'mimetypes:'.implode(',', array_keys(self::MIME_EXTENSIONS)),
            'extensions:webm,ogg,oga,mp4,m4a,aac,mp3,mpeg,wav',
        ];
    }

    public function store(Lead $lead, UploadedFile $file, int $duration, User $by): VoiceNote
    {
        $mime = (string) $file->getMimeType(); // sniffed from content, not the client header
        $ext = self::MIME_EXTENSIONS[$mime] ?? 'bin';
        $path = $file->storeAs('voice-notes/'.$lead->id, Str::uuid().'.'.$ext, 'local');

        return VoiceNote::query()->create([
            'lead_id' => $lead->id,
            'uploaded_by' => $by->id,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'duration_seconds' => max(0, min($duration, (int) settings('voice.max_seconds'))),
        ]);
    }
}
