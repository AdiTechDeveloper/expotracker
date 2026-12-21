<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ocr\OcrException;
use App\Services\Ocr\OcrManager;
use App\Services\Ocr\VisitingCardParser;
use App\Support\Phone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Card photo -> processed image on the private disk -> OCR -> parsed fields.
 * OCR failure never blocks the user: the image is kept and the form stays open.
 */
class CardScanService
{
    public function __construct(
        private ImageProcessor $images,
        private OcrManager $ocr,
        private VisitingCardParser $parser,
        private PendingCardStore $cards,
    ) {}

    /** @return array{card_token: string, ocr_ok: bool, fields: array<string, ?string>, message: ?string} */
    public function scan(UploadedFile $file, User $user): array
    {
        $path = $this->images->store($file, 'cards', (int) config('expotrack.ocr.max_dimension', 1600), 'jpg');

        $rawText = null;
        $fields = [];
        $message = null;
        $ok = false;

        try {
            $result = $this->ocr->driver()->extract(Storage::disk('local')->path($path));
            $rawText = $result->text !== '' ? $result->text : null;

            // Structured driver output wins; the parser fills whatever is missing.
            $parsed = $rawText ? $this->parser->parse($rawText) : [];
            $fields = array_merge(array_filter($parsed), array_filter($result->fields));
            $ok = $fields !== [];
            if (! $ok) {
                $message = 'No details could be read from the card. Please type them in.';
            }
        } catch (OcrException $e) {
            $message = $e->getMessage().' Please type the details in.';
        } catch (Throwable $e) {
            report($e);
            $message = 'Scanning failed. Please type the details in.';
        }

        if (! empty($fields['mobile'])) {
            $fields['mobile'] = Phone::normalize($fields['mobile']) ?? $fields['mobile'];
        }

        return [
            'card_token' => $this->cards->put($user, $path, $rawText),
            'ocr_ok' => $ok,
            'fields' => $fields,
            'message' => $message,
        ];
    }
}
