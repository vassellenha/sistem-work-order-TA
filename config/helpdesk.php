<?php

return [
    'company' => 'Adhi Karya',
    'product' => 'Sistem Work Order',

    /*
    |--------------------------------------------------------------------------
    | Login pengembangan — TANPA PASSWORD. Wajib mati di produksi.
    |--------------------------------------------------------------------------
    |
    | Masuk cukup dengan email ATAU nomor telepon. Tidak ada password sama
    | sekali: gunanya berpindah-pindah identitas dengan cepat untuk menguji hak
    | akses tiap role, dan meminta password hanya menambah langkah tanpa
    | menambah kepastian apa pun di mesin sendiri.
    |
    | KONSEKUENSINYA HARUS DIBACA UTUH: siapa pun yang tahu email seseorang bisa
    | MENJADI orang itu. Tidak ada lapisan kedua. Karena itu saklar ini bukan
    | sekadar pengatur kenyamanan — ia SATU-SATUNYA hal yang memisahkan alat uji
    | ini dari pembajakan akun. Produksi masuk lewat Portal SSO, titik.
    |
    | Dibaca dari APP_ENV lewat env(), BUKAN app()->isProduction(): berkas config
    | ikut ter-cache oleh `config:cache`, dan memanggil container saat cache
    | dibuat akan membekukan nilai lingkungan tempat cache itu dibuat.
    |
    | Jangan pernah menyetel HELPDESK_DEV_LOGIN=true di .env produksi.
    */
    'dev_login' => env('HELPDESK_DEV_LOGIN', env('APP_ENV', 'production') !== 'production'),

    /*
    |--------------------------------------------------------------------------
    | Alamat publik helpdesk — untuk tautan di EMAIL
    |--------------------------------------------------------------------------
    |
    | Alamat yang dibuka pengguna, BUKAN APP_URL. Di produksi APP_URL adalah IP
    | internal server, sedangkan pengguna masuk lewat Portal SSO:
    |
    |   HELPDESK_PUBLIC_URL="https://portal-sso.example.com/index.php/remote/new_remote/72//"
    |
    | Tulis persis seperti di atas, termasuk "//" di ujungnya. Kosong = pakai
    | APP_URL (lokal dan pengujian). Lihat App\Support\PublicUrl.
    */
    'public_url' => env('HELPDESK_PUBLIC_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Tenggang penutupan otomatis tiket yang sudah Resolved
    |--------------------------------------------------------------------------
    |
    | Berapa HARI tiket berstatus Resolved menunggu konfirmasi requester sebelum
    | ditutup sendiri oleh `tickets:auto-close`. Dihitung dari `resolved_at`,
    | bukan dari tanggal dibuat — dan reopen mengosongkan resolved_at, jadi
    | tiket yang dibuka kembali otomatis keluar dari hitungan.
    |
    | Angka 0 (atau negatif) MEMATIKAN fitur ini sepenuhnya; ia tidak berarti
    | "tutup seketika". Ini disengaja: nilai yang salah ketik lebih baik membuat
    | penyapu diam daripada menutup seluruh antrean tiket dalam satu jalan.
    |
    | Tiket yang tertutup lewat jalur ini TIDAK punya satisfaction_rating —
    | tidak ada yang memberi nilai — sehingga ia tidak ikut terhitung di rata-rata
    | rating Support IT. Itu memang yang diinginkan: rating karangan lebih buruk
    | daripada rating yang kosong.
    */
    'auto_close_resolved_after_days' => (int) env('HELPDESK_AUTO_CLOSE_DAYS', 3),

    /*
    | Masa simpan notifikasi lonceng.
    |
    | Dua ambang, bukan satu. Yang sudah dibaca adalah mayoritas dan sudah
    | selesai tugasnya, jadi dibuang lebih cepat. Yang belum dibaca masih
    | berupa sinyal yang belum sempat dilihat orangnya — pegawai yang cuti
    | sebulan tidak boleh pulang ke lonceng bersih padahal ada yang terlewat —
    | jadi ditahan lebih lama.
    |
    | Menghapusnya tidak menghilangkan informasi: catatan permanennya ada di
    | Audit Trail dan pada tiketnya sendiri. Notifikasi hanya pemberitahuan.
    |
    | Angka 0 (atau negatif) MEMATIKAN penyapuan untuk kelompok itu, sama
    | seperti auto_close di atas — nilai yang salah ketik lebih baik membuat
    | penyapu diam daripada mengosongkan lonceng seluruh perusahaan.
    */
    'notification_retention' => [
        'read_days' => (int) env('HELPDESK_NOTIFICATION_READ_DAYS', 30),
        'unread_days' => (int) env('HELPDESK_NOTIFICATION_UNREAD_DAYS', 90),
    ],

    // Centralized role metadata used by the role-select portal and the
    // sidebar navigation. Swap the dummy `route` targets for real
    // controller actions as each workspace is wired to the database.
    //
    // `role` adalah nama baris di tabel `roles` yang diwakili kunci ini. Itu
    // satu-satunya jembatan antara kunci URL/tampilan ('verificator') dan
    // identitas yang tersimpan di basis data ('Verificator'); middleware
    // `role:`, CurrentActor, dan switch role semuanya membacanya dari sini
    // supaya peta itu tidak ditulis ulang di tiga tempat berbeda.
    'roles' => [
        'requester' => [
            'key' => 'requester',
            'role' => 'Requester',
            'initials' => 'R',
            'label' => 'Requester',
            'description' => 'Membuat tiket baru, memantau status permintaan, dan melihat riwayat tiket sendiri.',
            'links' => [
                ['label' => 'Dashboard', 'route' => 'dashboard.requester'],
                ['label' => 'My Tickets', 'route' => 'requester.tickets'],
            ],
            'cta' => 'Dashboard · My Tickets →',
        ],
        'verificator' => [
            'key' => 'verificator',
            'role' => 'Verificator',
            'initials' => 'V',
            'label' => 'Verificator',
            'description' => 'Manajer divisi dan departemen. Memverifikasi permintaan pada tahap pertama persetujuan.',
            'links' => [
                ['label' => 'Verification Inbox', 'route' => 'dashboard.verificator'],
                ['label' => 'My Tickets', 'route' => 'verificator.tickets'],
            ],
            'cta' => 'Verification Inbox · My Tickets →',
        ],
        'approver' => [
            'key' => 'approver',
            'role' => 'Approver',
            'initials' => 'A',
            'label' => 'Approver',
            'description' => 'Manajer TI. Memberi persetujuan tahap kedua atas permintaan yang sudah diverifikasi.',
            'links' => [
                ['label' => 'Approval Inbox', 'route' => 'dashboard.approver'],
                ['label' => 'My Tickets', 'route' => 'approver.tickets'],
            ],
            'cta' => 'Approval Inbox · My Tickets →',
        ],
        'support' => [
            'key' => 'support',
            'role' => 'Support IT',
            'initials' => 'SI',
            'label' => 'Support IT',
            'description' => 'Menangani tiket yang ditugaskan sesuai Service Catalog dan mengelola progres penyelesaian.',
            'links' => [
                ['label' => 'Dashboard', 'route' => 'dashboard.support'],
                ['label' => 'My Tickets', 'route' => 'support.tickets'],
            ],
            'cta' => 'Dashboard · My Tickets →',
        ],
        'admin' => [
            'key' => 'admin',
            'role' => 'Administrator',
            'initials' => 'Ad',
            'label' => 'Admin',
            'description' => 'Konfigurasi user dan role, SLA, katalog layanan beserta kewajiban approval, dan audit trail.',
            'links' => [
                ['label' => 'Admin Console', 'route' => 'admin.dashboard'],
            ],
            'cta' => 'Admin Console →',
        ],
    ],

    // Top navigation for the Admin Console layout (resources/views/layouts/admin.blade.php).
    // Labels live in lang/{id,en}/admin.php under admin.nav.<key> and are resolved
    // in the view, not here: config is cached by `config:cache`, so calling __()
    // at this point would freeze one language into the cache file.
    'admin_nav' => [
        ['key' => 'dashboard', 'route' => 'admin.dashboard'],
        ['key' => 'users', 'route' => 'admin.users'],
        ['key' => 'integrations', 'route' => 'admin.integrations'],
        ['key' => 'sla', 'route' => 'admin.sla'],
        ['key' => 'audit', 'route' => 'admin.audit-trail'],
        ['key' => 'catalog', 'route' => 'admin.service-catalog'],
        ['key' => 'tickets', 'route' => 'admin.ticket-management'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Singkatan layanan untuk nomor tiket
    |--------------------------------------------------------------------------
    |
    | Dipakai TicketNumber::serviceCode(). Layanan yang TIDAK terdaftar di sini
    | disingkat otomatis: seluruh spasi dan tanda baca dibuang, lalu dibesarkan.
    |
    | Daftar ini hanya untuk nama yang penyingkatan otomatisnya jadi terlalu
    | panjang atau tidak dikenali orang. Singkatan otomatis tidak bisa menebak
    | istilah yang sudah biasa dipakai di kantor; itu pengetahuan organisasi,
    | bukan aturan teks. Karena itu daftarnya ditulis tangan.
    |
    | ATURAN: hanya huruf dan angka. Satu tanda hubung saja akan merusak
    | pembacaan nomor urut, yang diambil dari segmen terakhir nomor tiket.
    |
    | Kalau ada singkatan di bawah yang bukan istilah yang dipakai sehari-hari,
    | ganti saja — lalu jalankan `php artisan tickets:renumber` supaya tiket
    | lama ikut menyesuaikan.
    */
    'service_codes' => [
        'AKUN APLIKASI' => 'AKUN',
        'PERUBAHAN AKSES APLIKASI' => 'AKSES',
        'Asset Management System' => 'AMS',
        'LAYANAN TI UMUM' => 'LAYANANTI',
        'E-PROCUREMENT' => 'EPROC',
        'APLIKASI DOKUMEN' => 'DOKUMEN',
        'MANAJEMEN RISIKO' => 'RISIKO',
        'EMAIL KANTOR' => 'EMAIL',
        'PENYIMPANAN CLOUD' => 'CLOUD',
        'PORTAL SSO' => 'SSO',
        'HRIS ESS' => 'ESS',
    ],
];
