<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * App-wide settings stored in the `settings` table, cached forever and
 * falling back to config/expotrack.php defaults.
 */
class SettingsService
{
    private const CACHE_KEY = 'expotrack.settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'ocr.driver' => config('expotrack.ocr.driver'),
            'voice.max_seconds' => config('expotrack.voice.max_seconds'),
            'voice.max_kb' => config('expotrack.voice.max_kb'),
            'duplicate.match_fields' => ['mobile'],
            'whatsapp.enabled' => config('expotrack.whatsapp.enabled'),
            'exports.queue_threshold' => config('expotrack.exports.queue_threshold'),
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : ($default ?? Arr::get($this->defaults(), $key));
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            // Table may not exist yet (fresh install / before migrations).
            $stored = [];
        }

        return $this->loaded = array_merge($this->defaults(), $stored);
    }

    /** @param  array<string, mixed>  $values */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOLEAN);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public static function tableExists(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (Throwable) {
            return false;
        }
    }
}
