<?php

namespace Tests\Unit\Support;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function test_format_yang_diizinkan_editor_lolos_utuh(): void
    {
        $html = '<h2>Judul</h2><p><strong>tebal</strong> <em>miring</em> <u>garis</u></p>'
            .'<ul><li><p>satu</p></li></ul><ol><li><p>dua</p></li></ol>';

        $this->assertSame($html, RichText::sanitize($html));
    }

    public function test_tabel_tetap_utuh(): void
    {
        $html = '<table><tbody><tr><th colspan="2"><p>A</p></th></tr><tr><td><p>1</p></td><td><p>2</p></td></tr></tbody></table>';

        $bersih = RichText::sanitize($html);

        $this->assertStringContainsString('<th colspan="2">', $bersih);
        $this->assertStringContainsString('<td><p>1</p></td>', $bersih);
    }

    public function test_perataan_teks_dipertahankan_tetapi_gaya_lain_dibuang(): void
    {
        $bersih = RichText::sanitize('<p style="text-align: center; color: red">tengah</p><p style="position:fixed">x</p>');

        $this->assertStringContainsString('<p style="text-align: center">tengah</p>', $bersih);
        $this->assertStringNotContainsString('color', $bersih);
        $this->assertStringNotContainsString('position', $bersih);
    }

    public function test_skrip_dan_event_handler_dibuang(): void
    {
        $bersih = RichText::sanitize('<p onclick="alert(1)">hai</p><script>alert(1)</script><img src=x onerror=alert(1)>');

        $this->assertSame('<p>hai</p>', $bersih);
    }

    public function test_tautan_javascript_dibuang_dan_tautan_sah_dibuka_di_tab_baru(): void
    {
        $bersih = RichText::sanitize('<p><a href="javascript:alert(1)">jahat</a> <a href="https://example.com">sah</a></p>');

        $this->assertStringNotContainsString('javascript', $bersih);
        $this->assertStringContainsString('href="https://example.com"', $bersih);
        $this->assertStringContainsString('target="_blank"', $bersih);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $bersih);
    }

    public function test_teks_polos_lama_diubah_jadi_paragraf_dengan_karakter_di_escape(): void
    {
        $html = RichText::normalize("Printer rusak\nbaris dua\n\na < b & <script>");

        $this->assertSame('<p>Printer rusak<br />baris dua</p><p>a &lt; b &amp; &lt;script&gt;</p>', $html);
    }

    public function test_normalize_idempoten(): void
    {
        $sekali = RichText::normalize("baris\nkedua");

        $this->assertSame($sekali, RichText::normalize($sekali));
    }

    public function test_kosong_tetap_kosong(): void
    {
        $this->assertNull(RichText::normalize(null));
        $this->assertSame('', RichText::normalize(''));
        $this->assertTrue(RichText::isBlank('<p></p>'));
        $this->assertTrue(RichText::isBlank('<p>  <br /></p>'));
        $this->assertFalse(RichText::isBlank('<p>a</p>'));
    }

    public function test_teks_polos_untuk_notifikasi_membaca_seperti_kalimat(): void
    {
        $teks = RichText::toPlainText('<h2>Judul</h2><p>Satu &amp; dua</p><ul><li><p>poin</p></li></ul>');

        $this->assertSame("Judul\nSatu & dua\npoin", $teks);
    }

    public function test_teks_polos_dari_isian_lama_dikembalikan_apa_adanya(): void
    {
        $this->assertSame('a < b', RichText::toPlainText('a < b'));
    }
}
