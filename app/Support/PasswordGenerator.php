<?php

namespace App\Support;

/** Random passwords that always satisfy the password policy. */
final class PasswordGenerator
{
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const LOWER = 'abcdefghijkmnopqrstuvwxyz';
    private const DIGITS = '23456789';
    private const SYMBOLS = '!@#$%*?-_';

    /** Easy to read out and type, e.g. "Mango@4821" (word + @ + 4 digits). */
    public const WORDS = [
        'Mango', 'Tiger', 'River', 'Lotus', 'Eagle', 'Cloud', 'Pearl', 'Maple', 'Coral', 'Solar',
        'Amber', 'Cedar', 'Delta', 'Ember', 'Falcon', 'Garden', 'Harbor', 'Indigo', 'Jasmine', 'Kite',
        'Lemon', 'Meadow', 'Nova', 'Orbit', 'Panda', 'Quartz', 'Rocket', 'Saffron', 'Tulip', 'Velvet',
    ];

    public static function readable(): string
    {
        return self::WORDS[random_int(0, count(self::WORDS) - 1)].'@'.random_int(1000, 9999);
    }

    public static function make(int $length = 14): string
    {
        $sets = [self::UPPER, self::LOWER, self::DIGITS, self::SYMBOLS];
        $all = implode('', $sets);

        $chars = array_map(fn ($set) => $set[random_int(0, strlen($set) - 1)], $sets);
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher-Yates with a CSPRNG.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
