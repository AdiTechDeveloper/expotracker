<?php

namespace App\Support;

/**
 * Neutralises spreadsheet formula injection (CSV/Excel "DDE"): a cell that starts
 * with = + - @ tab or CR gets a leading apostrophe so it is shown as text and never
 * evaluated. Real phone numbers in E.164 (+9198...) are kept as they are.
 */
final class SpreadsheetSafe
{
    public static function cell(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        $value = (string) $value;

        if ($value === '' || preg_match('/^\+\d{6,15}$/', $value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** @param  array<int, mixed>  $row */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }
}
