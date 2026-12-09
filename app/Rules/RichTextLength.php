<?php

namespace App\Rules;

use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Batas panjang untuk isian berformat, dihitung dari TEKS yang terbaca.
 *
 * `max:5000` biasa menghitung HTML-nya, sehingga satu tabel kecil atau daftar
 * bernomor sudah menghabiskan jatah — orang ditolak padahal tulisannya
 * pendek. Markup-nya tetap dibatasi, tetapi longgar, hanya supaya muat di
 * kolom TEXT (65.535 byte) dan tidak dipakai untuk membanjiri server.
 */
final class RichTextLength implements ValidationRule
{
    public const MAX_HTML_BYTES = 60_000;

    public function __construct(private readonly int $maxChars) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (strlen($value) > self::MAX_HTML_BYTES) {
            $fail('Isian terlalu panjang atau formatnya terlalu rumit. Kurangi tabel atau format, lalu coba lagi.');

            return;
        }

        if (mb_strlen(RichText::toPlainText($value)) > $this->maxChars) {
            $fail("Isian maksimal {$this->maxChars} karakter.");
        }
    }
}
