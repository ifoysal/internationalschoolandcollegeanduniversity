<?php

namespace App\Support;

/**
 * Registers the bundled Bengali-capable fonts with dompdf.
 *
 * dompdf only embeds fonts listed in its installed-fonts cache, so the
 * TTFs in resources/fonts must be registered once per environment; the
 * generated font copies and metrics then live in storage/fonts.
 */
class PdfFonts
{
    private const FONTS = [
        ['Noto Sans Bengali', 'NotoSansBengali.ttf', 'normal'],
        ['Noto Sans Bengali', 'NotoSansBengali-Bold.ttf', 'bold'],
    ];

    public static function ensure(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $metrics = app('dompdf')->getFontMetrics();
        $options = app('dompdf')->getOptions();
        $registered = $metrics->getFontFamilies()[mb_strtolower('Noto Sans Bengali')] ?? [];

        foreach (self::FONTS as [$family, $file, $weight]) {
            $path = resource_path('fonts/'.$file);
            $type = $weight === 'bold' ? 'bold' : 'normal';
            if (! is_file($path) || self::isUsable($registered[$type] ?? null, $options->getFontDir())) {
                continue;
            }
            $metrics->registerFont(
                ['family' => $family, 'weight' => $weight, 'style' => 'normal'],
                'file://'.str_replace('\\', '/', $path),
            );
        }
    }

    private static function isUsable(?string $entry, string $fontDir): bool
    {
        if ($entry === null) {
            return false;
        }
        // Entries are either absolute paths or bare filenames inside font_dir.
        $path = (str_contains($entry, '/') || str_contains($entry, '\\') || preg_match('/^[A-Za-z]:/', $entry))
            ? $entry
            : $fontDir.'/'.$entry;

        return is_file($path) || is_file($path.'.ttf');
    }
}
