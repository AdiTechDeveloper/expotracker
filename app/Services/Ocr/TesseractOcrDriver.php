<?php

namespace App\Services\Ocr;

use thiagoalessio\TesseractOCR\TesseractOCR;
use Throwable;

/** Local Tesseract binary: free fallback / development driver. */
class TesseractOcrDriver implements OcrDriver
{
    public function extract(string $imagePath): OcrResult
    {
        try {
            $text = (new TesseractOCR($imagePath))
                ->executable(config('expotrack.ocr.tesseract.path', 'tesseract'))
                ->lang('eng')
                ->psm(11) // sparse text: suits business cards
                ->run();
        } catch (Throwable $e) {
            report($e);
            throw new OcrException('Local OCR (Tesseract) is not available on this server.');
        }

        return new OcrResult(trim((string) $text), [], 'tesseract');
    }
}
