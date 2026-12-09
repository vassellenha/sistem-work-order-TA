<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 | Penyapu notifikasi lonceng yang sudah lewat masa simpan.
 |
 | Pukul 02:30, sebelum jam kerja. Harian, bukan
 | tiap jam: yang disapu berumur puluhan hari, jadi menyapunya 24 kali sehari
 | tidak membuat satu baris pun hilang lebih cepat dalam ukuran yang berarti.
 |
 | Ambangnya di config/helpdesk.php dan bisa dimatikan dengan menyetelnya 0 —
 | jadi perintahnya tetap terdaftar dan tetap terlihat di `schedule:list`,
 | bukan disembunyikan di balik saklar.
 */
Schedule::command('notifications:purge')
    ->dailyAt('02:30')
    ->withoutOverlapping();

/*
 | Sinkronisasi data pegawai dari API perusahaan.
 |
 | Terdaftar hanya kalau saklarnya menyala (config
 | `integrations.employee_directory.auto_sync.enabled`, bawaannya MATI). Bukan
 | dijadwalkan lalu dijaga di dalam perintahnya: perintah yang terdaftar tapi
 | selalu keluar diam-diam tetap muncul di `schedule:list`, dan siapa pun yang
 | membacanya akan mengira sinkronisasinya berjalan.
 |
 | Alasan saklarnya mati secara bawaan ada di config/integrations.php —
 | ringkasnya, sinkronisasi menimpa kolom `status` yang mengunci akses.
 |
 | `withoutOverlapping` karena sinkronisasi penuh menyentuh seluruh baris users;
 | dua yang berjalan bersamaan bisa saling menimpa di tengah jalan.
 */
$autoSync = config('integrations.employee_directory.auto_sync');

if ($autoSync['enabled'] ?? false) {
    Schedule::command('employees:sync')
        ->dailyAt($autoSync['at'] ?? '03:00')
        ->withoutOverlapping();
}

/*
 | Penutup otomatis tiket yang sudah Resolved tapi tidak dikonfirmasi requester
 | (tenggang di config `helpdesk.auto_close_resolved_after_days`, bawaan 3 hari).
 |
 | TIAP JAM, bukan harian. Yang dijanjikan ke requester adalah sebuah countdown
 | di layar tiketnya; begitu hitungannya menyentuh nol, tiket harus benar-benar
 | tertutup dalam waktu dekat. Penyapu harian membuat countdown menampilkan
 | "habis" sampai belasan jam sebelum statusnya berubah — hitungan yang terlihat
 | bohong lebih buruk daripada tidak ada hitungan sama sekali.
 |
 | Tiap jam juga cukup murah: saringannya sudah dilakukan di basis data, dan
 | jalan yang tidak menemukan apa-apa tidak menyentuh satu baris pun.
 |
 | Aman diulang: tiket yang sudah Closed keluar dari saringan, jadi tidak ada
 | penutupan ganda maupun notifikasi kembar.
 */
Schedule::command('tickets:auto-close')
    ->hourly()
    ->withoutOverlapping();
