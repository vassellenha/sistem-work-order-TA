<?php

namespace App\Support;

use App\Support\RichText\TextAlignSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Isi berformat (rich text) untuk Deskripsi Detail tiket dan pesan Forum
 * Diskusi.
 *
 * Editor di browser mengirim HTML. HTML itu DATANG DARI PENGGUNA, dan layar
 * lain menampilkannya apa adanya — jadi server yang memutuskan tag apa yang
 * boleh tersimpan, bukan editornya. Daftar putih di bawah ini sengaja sama
 * persis dengan tombol yang ada di toolbar: apa pun di luar itu (skrip, gaya
 * bebas, gambar tempelan, iframe) dibuang tanpa sisa.
 *
 * Isian lama tersimpan sebagai teks polos. Isian itu TIDAK dimigrasi; saat
 * dibaca ia diubah menjadi paragraf dengan karakter yang di-escape, sehingga
 * "a < b" tetap terbaca "a < b" dan baris baru tetap jadi baris baru.
 */
final class RichText
{
    /**
     * Isian dianggap HTML dari editor bila dibuka tag blok yang memang dihasilkan
     * editor. Teks polos lama nyaris mustahil diawali pola ini; kalaupun ada,
     * akibatnya hanya disaring sebagai HTML — tidak pernah dijalankan.
     */
    private const HTML_PREFIX = '/^\s*<(p|h[1-6]|ul|ol|table|blockquote|pre|hr)\b[^>]*>/i';

    /** Batas masukan penyaring; batas panjang yang sesungguhnya dijaga oleh aturan validasi. */
    private const MAX_INPUT_BYTES = 200_000;

    private static ?HtmlSanitizer $sanitizer = null;

    public static function looksLikeHtml(string $value): bool
    {
        return preg_match(self::HTML_PREFIX, $value) === 1;
    }

    /**
     * Bentuk simpan-dan-tampil yang aman untuk isian apa pun, lama maupun baru.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return self::looksLikeHtml($value)
            ? self::sanitize($value)
            : self::fromPlainText($value);
    }

    public static function sanitize(string $html): string
    {
        return self::sanitizer()->sanitize($html);
    }

    /**
     * Teks polos → paragraf. Baris kosong memisahkan paragraf, baris baru
     * tunggal menjadi <br />, seperti yang dulu terlihat di textarea.
     */
    public static function fromPlainText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));

        $paragraphs = preg_split('/\n\s*\n/', $text) ?: [];

        return implode('', array_map(
            fn (string $p) => '<p>'.str_replace("\n", '<br />', e(trim($p))).'</p>',
            $paragraphs,
        ));
    }

    /**
     * Versi teks untuk tempat yang tidak bisa menampilkan HTML: notifikasi,
     * cuplikan Audit Trail, dan pencarian.
     */
    public static function toPlainText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (! self::looksLikeHtml($value)) {
            return trim($value);
        }

        $text = preg_replace('/<br\s*\/?>/i', "\n", $value) ?? $value;
        $text = preg_replace('/<\/(p|h[1-6]|li|tr|blockquote|pre)>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/(td|th)>/i', ' ', $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_filter(
            array_map(fn (string $line) => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line) ?? $line), explode("\n", $text)),
            fn (string $line) => $line !== '',
        );

        return implode("\n", $lines);
    }

    /** Editor yang dikosongkan tetap mengirim "<p></p>" — itu bukan isian. */
    public static function isBlank(?string $value): bool
    {
        return self::toPlainText($value) === '';
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('p', ['style'])
                ->allowElement('br')
                ->allowElement('h1', ['style'])
                ->allowElement('h2', ['style'])
                ->allowElement('h3', ['style'])
                ->allowElement('h4', ['style'])
                ->allowElement('strong')
                ->allowElement('b')
                ->allowElement('em')
                ->allowElement('i')
                ->allowElement('u')
                ->allowElement('s')
                ->allowElement('ul')
                ->allowElement('ol', ['start'])
                ->allowElement('li')
                ->allowElement('blockquote')
                ->allowElement('code')
                ->allowElement('pre')
                ->allowElement('hr')
                ->allowElement('a', ['href'])
                ->allowElement('table')
                ->allowElement('colgroup')
                ->allowElement('col', ['span'])
                ->allowElement('thead')
                ->allowElement('tbody')
                ->allowElement('tr')
                ->allowElement('th', ['colspan', 'rowspan'])
                ->allowElement('td', ['colspan', 'rowspan'])
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->forceAttribute('a', 'target', '_blank')
                ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
                ->withAttributeSanitizer(new TextAlignSanitizer)
                ->withMaxInputLength(self::MAX_INPUT_BYTES),
        );
    }
}
