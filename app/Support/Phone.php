<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/** Phone helpers. Numbers are stored in E.164 (+919876543210). */
final class Phone
{
    public static function normalize(?string $raw, ?string $region = null): ?string
    {
        $number = self::parse($raw, $region);

        return $number ? PhoneNumberUtil::getInstance()->format($number, PhoneNumberFormat::E164) : null;
    }

    public static function isValid(?string $raw, ?string $region = null): bool
    {
        return self::parse($raw, $region) !== null;
    }

    public static function isMobile(?string $raw, ?string $region = null): bool
    {
        $number = self::parse($raw, $region);
        if (! $number) {
            return false;
        }
        $type = PhoneNumberUtil::getInstance()->getNumberType($number);

        return in_array($type, [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true);
    }

    /** "+91 98765 43210" style, for display. */
    public static function display(?string $e164): string
    {
        $number = self::parse($e164);

        return $number ? PhoneNumberUtil::getInstance()->format($number, PhoneNumberFormat::INTERNATIONAL) : (string) $e164;
    }

    /** Digits only, without "+": the format WhatsApp APIs expect. */
    public static function digits(?string $e164): string
    {
        return preg_replace('/\D+/', '', (string) $e164);
    }

    private static function parse(?string $raw, ?string $region = null): ?PhoneNumber
    {
        // Devanagari digits (०-९) -> ASCII, as the original form supported.
        $raw = preg_replace_callback('/[\x{0966}-\x{096F}]/u', fn ($m) => (string) (mb_ord($m[0]) - 0x0966), (string) $raw);
        $raw = trim($raw);
        if ($raw === '' || ! preg_match('/\d/', $raw)) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $region ??= config('expotrack.default_region', 'IN');
        $digits = preg_replace('/\D+/', '', $raw);

        $candidates = [$raw];
        if (! str_starts_with($raw, '+') && strlen($digits) > 10) {
            $candidates[] = '+'.ltrim($digits, '0'); // e.g. 919876543210 or 00971...
        }

        foreach ($candidates as $candidate) {
            try {
                $number = $util->parse($candidate, $region);
                if ($util->isValidNumber($number)) {
                    return $number;
                }
            } catch (NumberParseException) {
                // try the next candidate
            }
        }

        return null;
    }
}
