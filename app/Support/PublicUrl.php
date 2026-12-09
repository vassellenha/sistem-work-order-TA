<?php

namespace App\Support;

/**
 * Alamat helpdesk seperti yang dibuka PENGGUNA, untuk tautan yang dibaca di
 * luar browser — tombol "Buka Tiket" di email.
 *
 * `route()` membentuk alamat dari APP_URL, yang di produksi adalah IP internal
 * server (192.168.11.56). Di dalam halaman itu tidak masalah: proxy portal
 * Portal SSO menulis ulang setiap alamat di HTML. Email tidak pernah melewati proxy
 * itu, jadi yang sampai ke kotak masuk adalah IP mentah — alamat yang tidak
 * bisa dipakai login (lihat docs/handover-portal-sinta.md).
 *
 * Bila HELPDESK_PUBLIC_URL kosong (lokal, pengujian), jatuh kembali ke url()
 * biasa, jadi perilaku lama tidak berubah.
 */
final class PublicUrl
{
    /** @param string $path jalur relatif, mis. hasil route(..., absolute: false) */
    public static function to(string $path): string
    {
        $base = trim((string) config('helpdesk.public_url'));

        if ($base === '') {
            return url($path);
        }

        /*
         | Basis disambung APA ADANYA, hanya ditambah satu garis miring bila
         | belum ada. Alamat Portal SSO berakhir dengan "72//" dan garis
         | ganda itu bagian dari formatnya; rtrim() akan merusaknya.
        */
        if (! str_ends_with($base, '/')) {
            $base .= '/';
        }

        return $base.ltrim($path, '/');
    }
}
