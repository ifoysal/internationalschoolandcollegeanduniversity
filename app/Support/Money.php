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
    public static function format(?int $poisha): string
    {
        return $poisha === null ? '—' : '৳'.number_format($poisha / 100, 2);
    }
}
