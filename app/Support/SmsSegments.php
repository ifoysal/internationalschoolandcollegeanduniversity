<?php

namespace App\Support;

/**
 * SMS segment calculator. Bangladeshi text is almost always UCS-2
 * (Bengali script), so both encodings are handled:
 *  - GSM-7: 160 chars single, 153 per concatenated segment
 *  - UCS-2 :  70 chars single,  67 per concatenated segment
 */
class SmsSegments
{
    private const GSM7_SINGLE = 160;

    private const GSM7_CONCAT = 153;

    private const UCS2_SINGLE = 70;

    private const UCS2_CONCAT = 67;

    /**
     * @return array{encoding: string, length: int, segments: int, chars_left: int}
     */
    public static function analyze(string $body): array
    {
        $length = mb_strlen($body);
        $gsm7 = self::isGsm7($body);

        if ($length === 0) {
            return ['encoding' => $gsm7 ? 'gsm7' : 'ucs2', 'length' => 0, 'segments' => 0, 'chars_left' => $gsm7 ? self::GSM7_SINGLE : self::UCS2_SINGLE];
        }

        [$single, $concat] = $gsm7
            ? [self::GSM7_SINGLE, self::GSM7_CONCAT]
            : [self::UCS2_SINGLE, self::UCS2_CONCAT];

        if ($length <= $single) {
            return ['encoding' => $gsm7 ? 'gsm7' : 'ucs2', 'length' => $length, 'segments' => 1, 'chars_left' => $single - $length];
        }

        $segments = (int) ceil($length / $concat);

        return [
            'encoding' => $gsm7 ? 'gsm7' : 'ucs2',
            'length' => $length,
            'segments' => $segments,
            'chars_left' => ($segments * $concat) - $length,
        ];
    }

    public static function isGsm7(string $body): bool
    {
        // GSM 03.38 default alphabet + extension chars + common whitespace.
        $charset = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà\^{}\\\\\[~\]|€";

        return preg_match('/[^'.preg_quote($charset, '/').']/u', $body) !== 1;
    }
}
