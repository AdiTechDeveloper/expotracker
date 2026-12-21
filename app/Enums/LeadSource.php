<?php

namespace App\Enums;

enum LeadSource: string
{
    use EnumHelpers;

    case VcardScan = 'vcard_scan';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::VcardScan => 'V-Card scan',
            self::Manual => 'Manual',
        };
    }
}
