<?php

namespace App\Enums;

use Illuminate\Support\Str;

trait EnumHelpers
{
    public function label(): string
    {
        return Str::headline($this->value);
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
