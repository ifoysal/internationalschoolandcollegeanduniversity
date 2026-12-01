<?php

namespace App\Support;

class Money
{
    /** BDT decimal input ( taka ) → integer poisha. */
    public static function toPoisha(int|float|string|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return (int) round(((float) str_replace(',', '', (string) $amount)) * 100);
    }

    /** Integer poisha → BDT decimal for forms. */
    public static function fromPoisha(?int $poisha): ?string
    {
        return $poisha === null ? null : number_format($poisha / 100, 2, '.', '');
    }

    /** Integer poisha → display string with thousands separators. */
    public static function format(int|float|string|null $poisha, int $decimals = 2): string
    {
        if ($poisha === null || $poisha === '') {
            return '—';
        }

        return '৳'.number_format(((float) $poisha) / 100, $decimals);
    }
}
