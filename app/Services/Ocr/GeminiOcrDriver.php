<?php

namespace App\Services\Ocr;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Google Gemini (vision LLM): returns the raw text and structured fields in one call. */
class GeminiOcrDriver implements OcrDriver
{
    public function extract(string $imagePath): OcrResult
    {
        $key = config('expotrack.ocr.gemini.key');
        if (blank($key)) {
            throw new OcrException('Card scanning is not configured (GEMINI_API_KEY missing).');
        }

        $prompt = 'This is a photo of a business (visiting) card. First transcribe every line of text into raw_text '
            .'(one line per printed line). Then extract: name (the person, not the company), designation, company, '
            .'mobile (if several numbers, prefer the mobile over landline/fax; keep the country code if printed), email, '
            .'website, address (full postal address on one line) and city. Use an empty string when a value is not clearly visible. Never guess.';

        try {
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(40)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/'.config('expotrack.ocr.gemini.model').':generateContent',
                [
                    'contents' => [['parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode((string) file_get_contents($imagePath))]],
                    ]]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'OBJECT',
                            'properties' => collect(['raw_text', 'name', 'designation', 'company', 'mobile', 'email', 'website', 'address', 'city'])
                                ->mapWithKeys(fn ($k) => [$k => ['type' => 'STRING']])->all(),
                            'required' => ['raw_text', 'name', 'mobile', 'company'],
                        ],
                    ],
                ]
            );
        } catch (Throwable $e) {
            report($e);
            throw new OcrException('The scanning service could not be reached.');
        }

        if ($res->status() === 429) {
            throw new OcrException('The scanning service is busy (usage limit reached).');
        }
        if (! $res->successful()) {
            throw new OcrException('The scanning service returned an error ('.$res->status().').');
        }

        $data = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
        if (! is_array($data)) {
            throw new OcrException('The card could not be read. Try a clearer photo.');
        }

        $s = fn ($k) => is_string($data[$k] ?? null) ? trim($data[$k]) : '';

        return new OcrResult($s('raw_text'), array_filter([
            'name' => $s('name'),
            'designation' => $s('designation'),
            'company_name' => $s('company'),
            'mobile' => $s('mobile'),
            'email' => $s('email'),
            'website' => $s('website'),
            'address' => $s('address'),
            'city' => $s('city'),
        ], fn ($v) => $v !== ''), 'gemini');
    }
}
