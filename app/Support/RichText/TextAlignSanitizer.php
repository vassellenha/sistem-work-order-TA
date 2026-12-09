<?php

namespace App\Support\RichText;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atribut `style` hanya boleh membawa perataan teks.
 *
 * Tombol rata kiri/tengah/kanan/penuh di editor menulis perataannya sebagai
 * `style="text-align: …"`. Membiarkan `style` lolos utuh berarti membuka
 * pintu CSS bebas — `position: fixed` saja sudah cukup untuk menutupi layar
 * orang lain dengan tampilan palsu. Jadi yang disisakan hanya satu deklarasi
 * itu, dengan nilai dari daftar tetap; selebihnya atributnya dibuang.
 */
final class TextAlignSanitizer implements AttributeSanitizerInterface
{
    private const ALIGNMENTS = ['left', 'center', 'right', 'justify'];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if (preg_match('/(?:^|;)\s*text-align\s*:\s*([a-z]+)\s*(?:;|$)/i', $value, $m) !== 1) {
            return null;
        }

        $align = strtolower($m[1]);

        return in_array($align, self::ALIGNMENTS, true) ? "text-align: {$align}" : null;
    }
}
