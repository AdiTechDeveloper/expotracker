<?php

namespace App\Enums;

enum WhatsAppMessageStatus: string
{
    use EnumHelpers;

    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Skipped = 'skipped';

    /** Order used to make webhook updates idempotent (never move backwards). */
    public function rank(): int
    {
        return match ($this) {
            self::Skipped => 0,
            self::Queued => 1,
            self::Sent => 2,
            self::Delivered => 3,
            self::Read => 4,
            self::Failed => 5,
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued => 'slate',
            self::Sent => 'blue',
            self::Delivered => 'indigo',
            self::Read => 'green',
            self::Failed => 'red',
            self::Skipped => 'amber',
        };
    }
}
