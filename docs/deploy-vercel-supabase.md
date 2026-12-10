# Deploy ke Vercel dengan database Supabase

Panduan ini untuk demo. Deployment produksi tetap di luar cakupan penelitian.

## Berkas yang dipakai

- `vercel.json`: mendaftarkan satu service container dan mengarahkan semua path ke sana.
- `Dockerfile.vercel`: build aset Vite, pasang dependensi PHP, jalankan FrankenPHP.
- `Caddyfile`: root di `public`, semua rute lewat `index.php`.
- `database/migrations/2026_12_10_120000_...`: melepas CHECK constraint lama di `audit_trails` khusus PostgreSQL.

## Variabel lingkungan di Vercel

| Nama | Isi |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | alamat deployment Vercel |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | host session pooler Supabase |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | `postgres.<project-ref>` |
| `DB_PASSWORD` | kata sandi database Supabase |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` |

Salin host dan username persis dari dialog Connect di dashboard Supabase.

## Migrasi dan seed

Jalankan dari laptop, bukan saat container start. Aktifkan `pdo_pgsql` di `php.ini` XAMPP dulu.

```
DB_CONNECTION=pgsql DB_HOST=... DB_PORT=5432 DB_DATABASE=postgres DB_USERNAME=... DB_PASSWORD=... DB_SSLMODE=require php artisan migrate --force --seed
```

Di PowerShell, set variabel dengan `$env:NAMA="nilai"` sebelum perintah artisan.

## Batasan di Vercel

- Disk container tidak awet. Lampiran tiket yang diunggah hilang saat instance berganti.
- Scheduler (`tickets:auto-close`, `notifications:purge`) tidak jalan sendiri. Perlu Vercel Cron.
- Antrean memakai `sync`, tidak ada worker.
- Kode belum diuji pada PostgreSQL. Suite PHPUnit berjalan di SQLite.
