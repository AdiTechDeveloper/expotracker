<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Audit trail writer. Never stores secrets: sensitive keys are scrubbed recursively.
 */
class ActivityLogger
{
    private const SENSITIVE = [
        'password', 'password_confirmation', 'current_password', 'token', 'access_token',
        'app_secret', 'secret', 'api_key', 'key', 'webhook_verify_token', 'two_factor_secret',
        'two_factor_recovery_codes', 'remember_token', 'authorization',
    ];

    /** @param  array<string, mixed>  $properties */
    public function log(string $action, ?Model $subject = null, array $properties = [], ?User $user = null): ?ActivityLog
    {
        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            $user ??= auth()->user();

            return ActivityLog::query()->create([
                'user_id' => $user?->getKey(),
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $this->scrub($properties) ?: null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 490, '') : null,
            ]);
        } catch (Throwable $e) {
            report($e); // auditing must never break the user's action

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function scrub(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), self::SENSITIVE, true)) {
                $data[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $data[$k] = $this->scrub($v);
            }
        }

        return $data;
    }
}
