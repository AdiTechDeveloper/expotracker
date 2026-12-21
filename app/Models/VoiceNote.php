<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class VoiceNote extends Model
{
    use SoftDeletes;

    protected $fillable = ['lead_id', 'uploaded_by', 'disk', 'path', 'mime_type', 'size_bytes', 'duration_seconds'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'duration_seconds' => 'integer'];
    }

    protected static function booted(): void
    {
        // Exhibitor users only ever see voice notes of their own leads (the Lead
        // global scope applies inside whereHas), so foreign IDs resolve to 404.
        static::addGlobalScope('owned', function (Builder $query) {
            $user = Auth::user();
            if ($user instanceof User && $user->isExhibitor()) {
                $query->whereHas('lead');
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withDefault(['name' => '—']);
    }

    /** MIME type to send to the browser (finfo reports WebM/MP4 audio as video/*). */
    public function playbackMime(): string
    {
        return match ($this->mime_type) {
            'video/webm' => 'audio/webm',
            'video/mp4', 'audio/x-m4a', 'audio/m4a' => 'audio/mp4',
            'application/ogg' => 'audio/ogg',
            default => $this->mime_type,
        };
    }

    public function durationLabel(): string
    {
        return sprintf('%d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60);
    }
}
