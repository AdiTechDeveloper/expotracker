<?php

namespace App\Services\Ocr;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Google Cloud Vision TEXT_DETECTION. The key is sent as a header, never in the URL/logs. */
class GoogleVisionOcrDriver implements OcrDriver
{
    public function extract(string $imagePath): OcrResult
    {
        $key = config('expotrack.ocr.google_vision.key');
        if (blank($key)) {
            throw new OcrException('Card scanning is not configured (GOOGLE_VISION_API_KEY missing).');
        }

        try {
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(30)
                ->post('https://vision.googleapis.com/v1/images:annotate', [
                    'requests' => [[
                        'image' => ['content' => base64_encode((string) file_get_contents($imagePath))],
                        'features' => [['type' => 'TEXT_DETECTION']],
                        'imageContext' => ['languageHints' => ['en']],
                    ]],
                ]);
        } catch (Throwable $e) {
            report($e);
            throw new OcrException('The scanning service could not be reached.');
        }

        if (! $res->successful() || $res->json('responses.0.error')) {
            throw new OcrException('The scanning service returned an error.');
        }

        $text = (string) ($res->json('responses.0.fullTextAnnotation.text') ?? $res->json('responses.0.textAnnotations.0.description') ?? '');

        return new OcrResult(trim($text), [], 'google_vision');
    }
}
