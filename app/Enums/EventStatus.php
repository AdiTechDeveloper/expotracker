<?php

namespace App\Enums;

enum EventStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Active => 'green',
            self::Completed => 'blue',
            self::Archived => 'amber',
        };
    }
}
