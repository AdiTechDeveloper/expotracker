{{--
    The main capture screen. $action, $participationField (html), $categories, $duplicateUrl, $ocrUrl (nullable)
--}}
@php
    $voiceEnabled = Route::has('voice-notes.stream');
    $lead = new \App\Models\Lead();
@endphp
<div x-data="leadForm"
     data-ocr-url="{{ $ocrUrl ?? '' }}"
     data-duplicate-url="{{ $duplicateUrl }}"
     data-max-seconds="{{ (int) settings('voice.max_seconds') }}"
     data-max-kb="{{ (int) settings('voice.max_kb') }}">

    <form x-ref="form" method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate
          x-on:submit="submit" class="space-y-4 pb-24">
        @csrf
        {{ $participationField }}

        @if (session('duplicate'))
            @php $dup = session('duplicate'); @endphp
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Possible duplicate:</strong> {{ $dup['duplicate']['name'] ?? '' }} ({{ $dup['duplicate']['reference_no'] ?? '' }}) was already saved at this event.
                <a href="{{ $dup['duplicate']['url'] ?? '#' }}" class="font-semibold underline">Open existing</a>
                <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="save_anyway" value="1" class="size-4"> Save anyway</label>
            </div>
        @endif

        {{-- 1. Scan --}}
        @if (! empty($ocrUrl))
            <section class="card card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="card-title">Scan visiting card</h2>
                        <p class="mt-1 text-sm text-slate-600">The photo will be used to fill in the details. Review them before saving.</p>
                    </div>
                    <span class="text-xs text-slate-400" x-show="cardToken" x-cloak>Card attached</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" class="btn btn-primary btn-lg col-span-2" x-on:click="pickCamera" x-bind:disabled="scanning">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M8.5 5l1.2-2h4.6l1.2 2H19a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h3.5z"/><circle cx="12" cy="12" r="4"/></svg>
                        <span x-show="!scanning">Scan visiting card</span><span x-show="scanning" x-cloak>Reading card…</span>
                    </button>
                    <button type="button" class="btn btn-secondary" x-on:click="pickGallery" x-bind:disabled="scanning">Upload photo</button>
                    <button type="button" class="btn btn-secondary" x-on:click="openCamera" x-show="canLiveCamera" x-bind:disabled="scanning">Live camera</button>
                </div>
                <input type="file" x-ref="cameraInput" accept="image/*" capture="environment" class="hidden" x-on:change="onCardSelected">
                <input type="file" x-ref="galleryInput" accept="image/jpeg,image/png,image/webp" class="hidden" x-on:change="onCardSelected">

                <div class="mt-3 flex items-start gap-3" x-show="cardPreview || scanMessage" x-cloak>
                    <template x-if="cardPreview">
                        <img x-bind:src="cardPreview" alt="Scanned card" class="h-16 w-24 rounded-lg border border-slate-200 object-cover">
                    </template>
                    <div class="flex-1">
                        <p class="text-sm" x-bind:class="scanFailed ? 'text-amber-700' : 'text-slate-600'" x-text="scanMessage"></p>
                        <button type="button" class="mt-1 text-xs text-slate-500 underline" x-show="cardPreview" x-on:click="removeCard">Remove card</button>
                    </div>
                </div>

                {{-- live camera overlay --}}
                <div class="fixed inset-0 z-50 flex flex-col bg-black" x-show="cameraOpen" x-cloak>
                    <video x-ref="video" playsinline muted class="min-h-0 flex-1 object-contain"></video>
                    <div class="flex items-center justify-between gap-3 p-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                        <button type="button" class="btn btn-secondary" x-on:click="closeCamera">Cancel</button>
                        <button type="button" class="btn btn-primary btn-lg flex-1" x-on:click="capturePhoto">Capture</button>
                    </div>
                </div>
            </section>
        @endif

        {{-- 2-4. Fields --}}
        @include('leads._fields', ['lead' => $lead, 'categories' => $categories])

        {{-- duplicate warning --}}
        <template x-if="duplicate">
            <div x-ref="duplicatePanel" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <div class="font-semibold">This visitor is already a lead at this event</div>
                <p class="mt-1"><span x-text="duplicate.name"></span> · <span x-text="duplicate.company_name"></span> · <span x-text="duplicate.reference_no"></span> · saved <span x-text="duplicate.created_at"></span></p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <a x-bind:href="duplicate.url" class="btn btn-secondary btn-sm">Open existing</a>
                    <label class="flex items-center gap-2 font-medium"><input type="checkbox" x-model="saveAnyway" class="size-5 rounded border-amber-400"> Save anyway</label>
                </div>
            </div>
        </template>
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" x-show="hasOtherEvents" x-cloak>
            <div class="font-semibold">Visited your stall before</div>
            <ul class="mt-1 space-y-0.5">
                <template x-for="item in otherEvents" x-bind:key="item.reference_no">
                    <li><a x-bind:href="item.url" class="underline" x-text="item.reference_no"></a> · <span x-text="item.event"></span> · <span x-text="item.created_at"></span></li>
                </template>
            </ul>
        </div>

        {{-- 5. Voice notes --}}
        @if ($voiceEnabled)
            <section class="card card-body">
                <h2 class="card-title mb-3">Voice notes</h2>
                <label class="mb-3 flex items-start gap-3">
                    <input type="checkbox" name="voice_consent" value="1" x-model="consent" class="mt-0.5 size-5 rounded border-slate-300 text-indigo-600">
                    <span class="text-sm"><span class="font-medium">Visitor consent taken</span><span class="block text-xs text-slate-500">Required before recording the conversation.</span></span>
                </label>

                <template x-if="canRecord">
                    <div class="flex items-center gap-3">
                        <button type="button" class="btn btn-danger btn-lg flex-1" x-show="!recording" x-on:click="startRecording" x-bind:disabled="recordDisabled">
                            <span class="size-3 rounded-full bg-white"></span> Record
                        </button>
                        <button type="button" class="btn btn-secondary btn-lg flex-1" x-show="recording" x-on:click="stopRecording">
                            <span class="size-3 animate-pulse rounded-sm bg-red-600"></span> Stop <span class="tabular-nums" x-text="timerText"></span>
                        </button>
                    </div>
                </template>
                <p class="text-sm text-amber-700" x-show="!canRecord" x-cloak>This browser cannot record audio. Use Chrome on Android or Safari on iOS (HTTPS needed).</p>
                <p class="mt-2 text-sm text-red-600" x-show="voiceError" x-text="voiceError" x-cloak></p>

                <ul class="mt-3 space-y-2">
                    <template x-for="(rec, i) in recordings" x-bind:key="rec.id">
                        <li class="rounded-xl border border-slate-200 p-3">
                            <div class="mb-2 flex items-center justify-between text-sm font-medium"><span x-text="rec.label"></span>
                                <button type="button" class="text-xs text-red-600 underline" x-on:click="discard(i)">Discard</button></div>
                            <audio controls preload="metadata" x-bind:src="rec.url" class="w-full"></audio>
                        </li>
                    </template>
                </ul>
                <p class="mt-2 text-xs text-slate-400">Max {{ intdiv((int) settings('voice.max_seconds'), 60) }} min per note. Recording again adds another note.</p>
            </section>
        @endif

        <div x-ref="errorBox" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" x-show="errorMessage" x-text="errorMessage" x-cloak role="alert"></div>

        <div class="fixed inset-x-0 bottom-16 z-20 border-t border-slate-200 bg-white/95 p-3 backdrop-blur sm:static sm:border-0 sm:bg-transparent sm:p-0">
            <div class="mx-auto max-w-3xl">
                <button class="btn btn-primary btn-lg w-full" x-bind:disabled="submitting">
                    <span x-text="submitLabel">Save lead</span>
                </button>
                <p class="mt-1 text-center text-xs text-slate-500">Company name and mobile number are required. All other details are optional.</p>
            </div>
        </div>
    </form>
</div>
