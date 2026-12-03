<?php

namespace App\Services;

class NprPrice
{
    public const DECIMAL = '/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/';

    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value, " \t\r\n");
        if (str_contains($value, ',')) {
            // International groups use three digits. Nepali groups use two digits before the final three.
            if (! preg_match('/\A(?:[1-9][0-9]{0,2}(?:,[0-9]{3})+|[1-9][0-9]?(?:,[0-9]{2})+,[0-9]{3})(?:\.[0-9]{1,2})?\z/', $value)) {
                return null;
            }
            $value = str_replace(',', '', $value);
        }

        return preg_match(self::DECIMAL, $value) ? $value : null;
    }
}
