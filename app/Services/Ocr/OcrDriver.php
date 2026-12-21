<?php

namespace App\Services\Ocr;

interface OcrDriver
{
    /** @throws OcrException */
    public function extract(string $imagePath): OcrResult;
}
