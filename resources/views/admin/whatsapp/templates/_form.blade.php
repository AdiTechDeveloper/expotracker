@php
    $map = old('variable_map', (array) $template->variable_map);
    $json = fn ($v) => $v ? json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
@endphp
<div class="grid gap-5 lg:grid-cols-3" x-data="templatePreview" data-samples='@json(\App\Models\WhatsAppTemplate::SAMPLE_VALUES)' @input="refresh" @change="refresh">
    <div class="card card-body grid gap-4 sm:grid-cols-2 lg:col-span-2">
        <x-form.select name="whatsapp_account_id" label="Account" :options="$accounts" :value="$template->whatsapp_account_id" required class="sm:col-span-2" />
        <x-form.input name="name" label="Template name (exactly as approved)" :value="$template->name" required placeholder="stall_thank_you" />
        <x-form.input name="language" label="Language code" :value="$template->language" required placeholder="en" />

        <div class="sm:col-span-2">
            <label for="body_preview" class="label">Body text (for preview only)</label>
            <textarea id="body_preview" name="body_preview" rows="5" x-ref="body" class="input" placeholder="Hi &#123;&#123;1&#125;&#125;, thank you for visiting &#123;&#123;2&#125;&#125;…">{{ old('body_preview', $template->body_preview) }}</textarea>
            <p class="field-hint">Copy the body from WhatsApp Manager. The real text always comes from the approved template.</p>
            @error('body_preview')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <fieldset class="sm:col-span-2">
            <legend class="label">Placeholders</legend>
            <p class="field-hint mb-2">Choose what fills each &#123;&#123;n&#125;&#125;. Leave unused ones empty.</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @for ($n = 1; $n <= 6; $n++)
                    <label class="flex items-center gap-2 text-sm">
                        <span class="w-12 shrink-0 font-mono text-slate-500">&#123;&#123;{{ $n }}&#125;&#125;</span>
                        <select name="variable_map[{{ $n }}]" data-placeholder="{{ $n }}" class="input">
                            <option value="">— not used —</option>
                            @foreach (\App\Models\WhatsAppTemplate::FIELDS as $field => $label)
                                <option value="{{ $field }}" @selected(($map[$n] ?? $map[(string) $n] ?? null) === $field)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                @endfor
            </div>
            @error('variable_map')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>

        <details class="sm:col-span-2" @if ($template->header_config || $template->button_config || $errors->hasAny(['header_config', 'button_config'])) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-slate-700">Header / buttons (advanced, optional)</summary>
            <div class="mt-3 grid gap-4">
                <div>
                    <label for="header_config" class="label">Header (JSON)</label>
                    <textarea id="header_config" name="header_config" rows="3" class="input font-mono text-xs" placeholder='{"type":"image","link":"https://…"}  or Mart2Meta: {"media_type":"image","media_url":"https://…"}'>{{ old('header_config', $json($template->header_config)) }}</textarea>
                    @error('header_config')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="button_config" class="label">Buttons (JSON list, Meta only)</label>
                    <textarea id="button_config" name="button_config" rows="3" class="input font-mono text-xs" placeholder='[{"sub_type":"url","index":"0","parameters":[{"type":"text","text":"abc"}]}]'>{{ old('button_config', $json($template->button_config)) }}</textarea>
                    @error('button_config')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </details>

        <div class="space-y-3 sm:col-span-2">
            <x-form.checkbox name="is_default" label="Default template for this account" :checked="$template->is_default" />
            <x-form.checkbox name="is_active" label="Active" :checked="$template->is_active ?? true" />
        </div>
    </div>

    <aside class="card card-body h-fit">
        <h2 class="card-title mb-3">Preview</h2>
        <div class="rounded-2xl rounded-tl-sm bg-[#dcf8c6] p-3 text-sm whitespace-pre-line text-slate-800 shadow-sm" x-text="previewText"></div>
        <p class="mt-2 text-xs text-slate-500">With sample values. Visitor names and companies are cleaned (no line breaks, max 60 characters).</p>
    </aside>
</div>
