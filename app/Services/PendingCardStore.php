<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Holds a scanned card image between the OCR request and the lead submission.
 * The token is bound to the user who scanned it, so it cannot be reused by anyone else.
 */
class PendingCardStore
{
    private const TTL_MINUTES = 180;

    public function put(User $user, string $path, ?string $rawText): string
    {
        $token = (string) Str::uuid();
        Cache::put($this->key($token), ['user_id' => $user->id, 'path' => $path, 'raw_text' => $rawText], now()->addMinutes(self::TTL_MINUTES));

        return $token;
    }

    /** @return array{path: string, raw_text: ?string}|null */
    public function pull(User $user, ?string $token): ?array
    {
        if (! $token || ! Str::isUuid($token)) {
            return null;
        }

        $data = Cache::get($this->key($token));
        if (! is_array($data) || (int) $data['user_id'] !== $user->id || ! Storage::disk('local')->exists($data['path'])) {
            return null;
        }

        Cache::forget($this->key($token));

        return ['path' => $data['path'], 'raw_text' => $data['raw_text']];
    }

    private function key(string $token): string
    {
        return 'pending-card:'.$token;
    }
}
