{{-- Voice notes list + "record another" for an existing lead. Needs $lead with voiceNotes loaded. --}}
<section class="card card-body">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="card-title">Voice notes</h2>
        <span class="text-xs text-slate-500">{{ $lead->voiceNotes->count() }}</span>
    </div>

    @forelse ($lead->voiceNotes as $note)
        <div class="border-t border-slate-100 py-3 first:border-t-0 first:pt-0">
            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span>{{ $note->created_at->format('d M Y, h:i A') }} · {{ $note->durationLabel() }} · {{ $note->uploader->name }}</span>
                @can('delete', $note)
                    <form method="POST" action="{{ route('voice-notes.destroy', $note) }}" data-confirm="Delete this voice note?">@csrf @method('DELETE')
                        <button class="text-red-600 hover:underline">Delete</button>
                    </form>
                @endcan
            </div>
            <audio controls preload="metadata" class="w-full" src="{{ route('voice-notes.stream', $note) }}">
                Your browser cannot play this recording.
            </audio>
        </div>
    @empty
        <p class="text-sm text-slate-500">No voice notes.</p>
    @endforelse

    @can('update', $lead)
        <div x-data="voiceAttach" class="mt-4 border-t border-slate-100 pt-4"
             data-url="{{ route('voice-notes.store', $lead) }}"
             data-max-seconds="{{ (int) settings('voice.max_seconds') }}"
             data-max-kb="{{ (int) settings('voice.max_kb') }}"
             data-consent="{{ $lead->voice_consent ? '1' : '0' }}">
            <label class="mb-3 flex items-center gap-2 text-sm" x-show="!consentGiven">
                <input type="checkbox" x-model="consent" class="size-5 rounded border-slate-300"> Visitor consent taken
            </label>
            <div class="flex items-center gap-3">
                <button type="button" class="btn btn-secondary" x-show="!recording" x-on:click="start" x-bind:disabled="startDisabled">
                    <span class="size-2.5 rounded-full bg-red-600"></span> <span x-text="startLabel">Record a voice note</span>
                </button>
                <button type="button" class="btn btn-danger" x-show="recording" x-cloak x-on:click="stop">
                    Stop &amp; save <span class="tabular-nums" x-text="timerText"></span>
                </button>
            </div>
            <p class="mt-2 text-sm text-red-600" x-show="error" x-text="error" x-cloak></p>
        </div>
    @endcan
</section>
