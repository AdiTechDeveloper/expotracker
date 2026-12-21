<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ocr\OcrManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const DUPLICATE_FIELDS = ['mobile' => 'Mobile number', 'email' => 'Email address'];

    public function edit(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return view('admin.settings', [
            'settings' => settings()->all(),
            'ocrOptions' => OcrManager::options(),
            'ocrKeys' => [
                'gemini' => filled(config('expotrack.ocr.gemini.key')),
                'google_vision' => filled(config('expotrack.ocr.google_vision.key')),
                'tesseract' => true,
                'null' => true,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'ocr_driver' => ['required', Rule::in(array_keys(OcrManager::options()))],
            'voice_max_seconds' => ['required', 'integer', 'min:10', 'max:900'],
            'voice_max_kb' => ['required', 'integer', 'min:256', 'max:51200'],
            'duplicate_match_fields' => ['required', 'array', 'min:1'],
            'duplicate_match_fields.*' => [Rule::in(array_keys(self::DUPLICATE_FIELDS))],
            'whatsapp_enabled' => ['boolean'],
            'exports_queue_threshold' => ['required', 'integer', 'min:100', 'max:100000'],
        ], ['duplicate_match_fields.required' => 'Choose at least one field for the duplicate check.']);

        $values = [
            'ocr.driver' => $data['ocr_driver'],
            'voice.max_seconds' => (int) $data['voice_max_seconds'],
            'voice.max_kb' => (int) $data['voice_max_kb'],
            'duplicate.match_fields' => array_values($data['duplicate_match_fields']),
            'whatsapp.enabled' => $request->boolean('whatsapp_enabled'),
            'exports.queue_threshold' => (int) $data['exports_queue_threshold'],
        ];
        $before = settings()->all();
        settings()->set($values);

        $changed = array_keys(array_filter($values, fn ($v, $k) => ($before[$k] ?? null) != $v, ARRAY_FILTER_USE_BOTH));
        activity()->log('settings.updated', null, ['changed' => $changed]);

        return back()->with('status', 'Settings saved.');
    }
}
