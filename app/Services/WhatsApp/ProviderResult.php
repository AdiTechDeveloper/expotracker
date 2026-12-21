<?php

namespace App\Services\WhatsApp;

final class ProviderResult
{
    /** @param  array<string, mixed>  $payload  request payload without secrets */
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $messageId = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly bool $retryable = false,
        public readonly array $payload = [],
        public readonly ?string $info = null,
    ) {}

    public static function success(?string $messageId, array $payload = [], ?string $info = null): self
    {
        return new self(true, $messageId, payload: $payload, info: $info);
    }

    public static function failure(?string $code, string $message, bool $retryable = false, array $payload = []): self
    {
        return new self(false, null, $code, mb_substr($message, 0, 1000), $retryable, $payload);
    }
}
