<?php

namespace App\Services\Ocr;

final class OcrResult
{
    /** @param  array<string, string|null>  $fields  structured fields when the driver provides them (e.g. Gemini) */
    public function __construct(
        public readonly string $text,
        public readonly array $fields = [],
        public readonly string $driver = '',
    ) {}
}
