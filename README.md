# Sistem Work Order

Aplikasi web untuk mengelola permintaan layanan TI (work order) dengan alur persetujuan dua tahap. Dibangun sebagai artefak Tugas Akhir, dengan Laravel 13 di sisi server dan React 19 (islands) di sisi tampilan.

Semua nama pegawai, email, dan nama aplikasi internal di repositori ini adalah data dummy.

## Peran

| Peran | Tugas |
|---|---|
| Requester | Membuat tiket, memantau status, memberi rating saat tiket selesai |
| Verificator | Manajer divisi atau departemen. Tahap persetujuan pertama |
| Approver | Manajer TI. Tahap persetujuan kedua |
| Support IT | Mengerjakan tiket sesuai PIC di Service Catalog |
| Administrator | Mengelola pengguna, Service Catalog, kebijakan SLA, dan audit trail |

## Alur tiket

```
Requester -> Verificator -> Approver -> Support IT -> Selesai
```

- Keputusan di tiap tahap: Disetujui, Minta Perbaikan, atau Ditolak. Catatan wajib diisi.
- Perlu tidaknya approval ditentukan per subjek di Service Catalog. Access Request selalu butuh approval, kecuali Reset Password dan Unlock.
- Tiket yang tidak butuh approval langsung masuk ke Support IT.

## SLA

- Status: Within SLA, Warning, Breach.
- Ambang Warning: 80% untuk Critical dan High, 75% untuk Medium, 70% untuk Low.
- Timer mulai saat tiket dikirim dan tidak berhenti selama proses approval.
- SLA disembunyikan saat tiket berstatus Draft, Returned, Waiting for Approval, atau Rejected. Tiket yang dikirim ulang mendapat SLA baru.

## Fitur lain

- Rating 1 sampai 5 pada dua kategori: kecepatan dan kualitas solusi.
- Audit trail untuk aksi penting.
- Dashboard per peran.

## Sistem desain

Palet netral: graphite `#20262c` sebagai warna utama, steel `#5d6b78` untuk elemen sekunder, dan oranye `#f26b21` (`#ff8a4c` di mode gelap) sebagai aksen. Token ada di `resources/css/app.css`.

- Skala `blue-*` Tailwind dipetakan ulang ke graphite, sehingga tombol utama, status terpilih, dan tautan berubah di semua layar sekaligus. Merah bahaya memakai `red-*`.
- Donut kategori tiket mengikuti warna tema. Warna status SLA (hijau, kuning, merah) dan prioritas tetap karena membawa arti.
- Logo berupa wordmark "Work Order" dengan huruf W berbentuk rangka batang, dibuat sendiri untuk proyek ini.
- Radius dan bayangan dirapatkan: bayangan berupa garis tipis berlapis, tidak lagi kabut abu-abu lebar.
- Gerak memakai kurva `--ease-out` dan `--ease-in-out` buatan sendiri. Setiap tombol mengecil ke 0,97 saat ditekan, modal masuk dari skala 0,96 dengan fade, dan tidak ada `transition: all`.
- Pengguna dengan `prefers-reduced-motion` tidak mendapat animasi gerak.

## Menjalankan secara lokal

Kebutuhan: PHP 8.3, Composer, Node 20 atau lebih baru.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # jika memakai SQLite
php artisan migrate --seed
npm run build                    # atau npm run dev
php artisan serve
```

Untuk SQLite, set `DB_CONNECTION=sqlite` di `.env`.

## Akun demo

Semua akun memakai domain `example.com`. Dev login hanya meminta email, tanpa kata sandi, dan aktif selama `APP_ENV` bukan production.

| Peran | Email |
|---|---|
| Requester | andika.saputra@example.com |
| Verificator | dimas.haryanto@example.com |
| Approver | gilang.ramadhan@example.com |
| Administrator | hana.pertiwi@example.com |
| Support IT | indra.wijaya@example.com |

## Pengujian

```bash
php vendor/bin/phpunit
node --test resources/js/lib/*.test.js
```

## Struktur singkat

- `app/Support/ApprovalRouting.php`: aturan routing dua tahap approval.
- `app/Support/TicketFlow.php` dan `TicketTimeline.php`: riwayat status tiket.
- `app/Http/Controllers/ApprovalController.php`: dipakai bersama oleh Verificator dan Approver, dibedakan lewat parameter tahap pada rute.
- `database/seeders`: data dummy pengguna, Service Catalog, dan tiket contoh.
- `resources/js`: komponen React per halaman.
