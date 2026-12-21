<?php

namespace App\Enums;

enum WhatsAppMode: string
{
    use EnumHelpers;

    case Default = 'default';
    case Custom = 'custom';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Default => 'Default account',
            self::Custom => 'Own (custom) account',
            self::Disabled => 'Disabled',
        };
    }
}
