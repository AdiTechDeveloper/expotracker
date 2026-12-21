<?php

namespace App\Enums;

enum LeadStatus: string
{
    use EnumHelpers;

    case New = 'new';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case NotInterested = 'not_interested';
    case Converted = 'converted';

    public function color(): string
    {
        return match ($this) {
            self::New => 'blue',
            self::Contacted => 'indigo',
            self::Interested => 'amber',
            self::NotInterested => 'slate',
            self::Converted => 'green',
        };
    }
}
