<?php

namespace App\Support;

/**
 * Normalises Bangladeshi phone numbers to the local 01XXXXXXXXX form.
 * Returns null when the input cannot be a BD mobile number.
 */
class BdPhone
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        }

        // BD mobile: 01 followed by 9 digits.
        return preg_match('/^01\d{9}$/', $digits) === 1 ? $digits : null;
    }
}
