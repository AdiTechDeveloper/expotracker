<?php

namespace App\Http\Controllers;

use App\Services\CardScanService;
use App\Services\ImageProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Intervention\Image\Exceptions\DecoderException;

/** POST /exhibitor/ocr and /admin/ocr (authenticated, rate limited JSON endpoint). */
class OcrController extends Controller
{
    public function __invoke(Request $request, CardScanService $scanner): JsonResponse
    {
        $request->validate([
            'card' => ['required', 'file', ...ImageProcessor::rules((int) config('expotrack.ocr.max_image_kb', 10240))],
        ], [
            'card.image' => 'Please upload a photo (JPG, PNG or WebP).',
            'card.mimes' => 'Please upload a photo (JPG, PNG or WebP).',
            'card.max' => 'The photo is too large.',
        ]);

        try {
            $result = $scanner->scan($request->file('card'), $request->user());
        } catch (DecoderException) {
            return response()->json(['message' => 'This image could not be opened. Please take the photo again.'], 422);
        }

        activity()->log('lead.card_scanned', null, ['ocr_ok' => $result['ocr_ok']]);

        return response()->json($result);
    }
}
