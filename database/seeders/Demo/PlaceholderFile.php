<?php

namespace Database\Seeders\Demo;

/**
 * Stand-in scans for the demo applications, written byte by byte without any image library, so the seeder runs on the
 * production image too: a card in a colour of its own for the photos of ID cards, and a page of PDF for the papers.
 */
final class PlaceholderFile
{
    /**
     * A 640×400 PNG card: a frame and a band across the top in a deep shade of the hue, the rest in a light one.
     */
    public static function card(int $hue): string
    {
        [$width, $height, $border] = [640, 400, 6];
        [$light, $dark] = [pack('C3', ...self::rgb($hue, 0.45, 0.88)), pack('C3', ...self::rgb($hue, 0.50, 0.40))];
        $solidRow = "\0".str_repeat($dark, $width);
        $framedRow = "\0".str_repeat($dark, $border).str_repeat($light, $width - 2 * $border).str_repeat($dark, $border);
        $pixels = '';

        for ($y = 0; $y < $height; $y++) {
            $pixels .= ($y < 80 || $y >= $height - $border) ? $solidRow : $framedRow;
        }

        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNC5', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', zlib_encode($pixels, ZLIB_ENCODING_DEFLATE))
            .$chunk('IEND', '');
    }

    /**
     * A one-page A4 PDF that says which document and page it stands in for.
     */
    public static function page(string $title, int $page, int $pages): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], "Etimad demo: {$title}, page {$page} of {$pages}");
        $stream = "BT /F1 18 Tf 60 760 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /**
     * HSL → RGB, each channel 0–255.
     *
     * @return array{int, int, int}
     */
    private static function rgb(int $hue, float $saturation, float $lightness): array
    {
        $chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
        $second = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
        $match = $lightness - $chroma / 2;

        [$r, $g, $b] = match (intdiv($hue, 60) % 6) {
            0 => [$chroma, $second, 0],
            1 => [$second, $chroma, 0],
            2 => [0, $chroma, $second],
            3 => [0, $second, $chroma],
            4 => [$second, 0, $chroma],
            default => [$chroma, 0, $second],
        };

        return [(int) round(($r + $match) * 255), (int) round(($g + $match) * 255), (int) round(($b + $match) * 255)];
    }
}
