<x-layouts.admin title="Settings">
    <x-page-header title="Settings" subtitle="App-wide options. Saving asks for your password." />
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <section class="card card-body">
            <h2 class="card-title mb-3">Visiting card scanning (OCR)</h2>
            <fieldset class="space-y-2">
                <legend class="sr-only">OCR engine</legend>
                @foreach ($ocrOptions as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-checked:border-indigo-500 has-checked:bg-indigo-50">
                        <input type="radio" name="ocr_driver" value="{{ $value }}" class="mt-0.5" @checked(old('ocr_driver', $settings['ocr.driver']) === $value)>
                        <span class="text-sm">
                            <span class="font-medium text-slate-800">{{ $label }}</span>
                            @unless ($ocrKeys[$value] ?? true)<span class="block text-xs text-amber-700">API key not set in .env, so this engine will not work yet.</span>@endunless
                        </span>
                    </label>
                @endforeach
            </fieldset>
            @error('ocr_driver')<p class="field-error">{{ $message }}</p>@enderror
        </section>

        <section class="card card-body grid gap-4 sm:grid-cols-2">
            <h2 class="card-title sm:col-span-2">Voice notes</h2>
            <x-form.input name="voice_max_seconds" type="number" label="Maximum length (seconds)" :value="$settings['voice.max_seconds']" min="10" max="900" required />
            <x-form.input name="voice_max_kb" type="number" label="Maximum file size (KB)" :value="$settings['voice.max_kb']" min="256" max="51200" required
                          hint="Keep below PHP upload_max_filesize on the server." />
        </section>

        <section class="card card-body">
            <h2 class="card-title mb-1">Duplicate check</h2>
            <p class="mb-3 text-sm text-slate-500">Warn when a visitor with the same… is already saved by the same exhibitor at the same event.</p>
            @php $dup = (array) old('duplicate_match_fields', $settings['duplicate.match_fields']); @endphp
            <div class="flex flex-wrap gap-4">
                @foreach (\App\Http\Controllers\Admin\SettingsController::DUPLICATE_FIELDS as $value => $label)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="duplicate_match_fields[]" value="{{ $value }}" class="size-5 rounded" @checked(in_array($value, $dup, true))> {{ $label }}</label>
                @endforeach
            </div>
            @error('duplicate_match_fields')<p class="field-error">{{ $message }}</p>@enderror
        </section>

        <section class="card card-body grid gap-4 sm:grid-cols-2">
            <h2 class="card-title sm:col-span-2">WhatsApp & exports</h2>
            <x-form.checkbox name="whatsapp_enabled" label="Send WhatsApp thank-you messages" :checked="$settings['whatsapp.enabled']"
                             hint="Master switch. When off, leads are still saved and messages are recorded as skipped." class="sm:col-span-2" />
            <x-form.input name="exports_queue_threshold" type="number" label="Queue exports larger than (rows)" :value="$settings['exports.queue_threshold']" min="100" max="100000" required
                          hint="Smaller exports download immediately; larger ones are prepared in the background (needs the queue worker)." />
        </section>

        <div class="flex justify-end"><button class="btn btn-primary">Save settings</button></div>
    </form>
</x-layouts.admin>
