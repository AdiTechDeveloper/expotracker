<?php

namespace App\Enums;

enum ExportStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function color(): string
    {
        return match ($this) {
            self::Pending, self::Processing => 'slate',
            self::Completed => 'green',
            self::Failed => 'red',
        };
    }
}
