<?php

namespace App\Services\Ocr;

/** Picks the OCR driver configured in settings (falls back to OCR_DRIVER in .env). */
class OcrManager
{
    public const DRIVERS = [
        'gemini' => GeminiOcrDriver::class,
        'google_vision' => GoogleVisionOcrDriver::class,
        'tesseract' => TesseractOcrDriver::class,
        'null' => NullOcrDriver::class,
    ];

    public function driver(?string $name = null): OcrDriver
    {
        $name ??= (string) settings('ocr.driver', config('expotrack.ocr.driver'));

        return app(self::DRIVERS[$name] ?? NullOcrDriver::class);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'gemini' => 'Google Gemini (recommended: reads and understands the card)',
            'google_vision' => 'Google Cloud Vision (text detection + parser)',
            'tesseract' => 'Tesseract (local, free; needs the binary installed)',
            'null' => 'Off (photo only, manual entry)',
        ];
    }
}
