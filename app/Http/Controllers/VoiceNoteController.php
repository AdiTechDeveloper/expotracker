<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\VoiceNote;
use App\Services\VoiceNoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VoiceNoteController extends Controller
{
    /** Attach a voice note to an existing lead (from the lead detail page). */
    public function store(Request $request, Lead $lead, VoiceNoteService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $lead);

        $request->validate([
            'voice_note' => ['required', ...VoiceNoteService::fileRules()],
            'duration' => ['required', 'integer', 'min:0', 'max:'.(int) settings('voice.max_seconds')],
            'voice_consent' => [$lead->voice_consent ? 'nullable' : 'accepted'],
        ], [
            'voice_consent.accepted' => 'Tick "Visitor consent taken" before recording.',
            'voice_note.mimetypes' => 'Voice notes must be audio recordings.',
            'voice_note.max' => 'The recording is too large.',
        ]);

        if (! $lead->voice_consent) {
            $lead->forceFill(['voice_consent' => true])->save();
        }

        $note = $service->store($lead, $request->file('voice_note'), $request->integer('duration'), $request->user());
        activity()->log('voice_note.uploaded', $lead, ['voice_note_id' => $note->id]);

        return $request->expectsJson()
            ? response()->json(['id' => $note->id], 201)
            : back()->with('status', 'Voice note added.');
    }

    /** Streams from the private disk; BinaryFileResponse honours Range requests so seeking works. */
    public function stream(VoiceNote $voiceNote): BinaryFileResponse
    {
        $this->authorize('view', $voiceNote);

        $disk = Storage::disk($voiceNote->disk);
        abort_unless($disk->exists($voiceNote->path), 404);

        $response = response()->file($disk->path($voiceNote->path), [
            'Content-Type' => $voiceNote->playbackMime(),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
        $response->setContentDisposition('inline', 'voice-note-'.$voiceNote->id.'.'.pathinfo($voiceNote->path, PATHINFO_EXTENSION));

        return $response;
    }

    public function destroy(VoiceNote $voiceNote): RedirectResponse
    {
        $this->authorize('delete', $voiceNote);

        $voiceNote->delete();
        activity()->log('voice_note.deleted', $voiceNote, ['lead_id' => $voiceNote->lead_id]);

        return back()->with('status', 'Voice note deleted.');
    }
}
