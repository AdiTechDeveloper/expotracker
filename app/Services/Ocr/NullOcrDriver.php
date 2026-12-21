<?php

namespace App\Services\Ocr;

/** No OCR: keeps the card image, the user types the details. Also the test driver. */
class NullOcrDriver implements OcrDriver
{
    /** @param  array<string, string>  $fields */
    public function __construct(private string $text = '', private array $fields = []) {}

    public function extract(string $imagePath): OcrResult
    {
        return new OcrResult($this->text, $this->fields, 'null');
    }
}
