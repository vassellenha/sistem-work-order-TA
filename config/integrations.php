<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ADHI Employee Directory
    |--------------------------------------------------------------------------
    |
    | Hanya driver "mock" yang tersedia: membaca fixture lokal (data karangan)
    | sehingga tidak ada koneksi ke API perusahaan mana pun.
    |
    */

    'employee_directory' => [

        'driver' => env('EMPLOYEE_DIRECTORY_DRIVER', 'mock'),

        /*
        | Fixture bawaan berisi 25 pegawai contoh dan IKUT ter-commit — itu
        | sebabnya isinya harus tetap data karangan. Endpoint aslinya dibatasi
        | per IP dan bisa menolak kapan saja, jadi path-nya dibuat bisa
        | dialihkan: simpan satu tarikan asli ke tempat yang di-gitignore
        | (storage/app/private/ diabaikan seluruhnya) lalu arahkan ke situ untuk
        | mengembangkan dengan data sungguhan tanpa menyentuh jaringan.
        |
        | JANGAN pernah menimpa fixture bawaan dengan tarikan asli: 3.847 nama,
        | nomor telepon, dan surel karyawan akan masuk ke riwayat git secara
        | permanen, dan riwayat git tidak bisa benar-benar dibersihkan setelah
        | ter-push.
        |
        | Nilainya ditulis relatif terhadap root proyek (mis.
        | `storage/app/private/employees-real.json`), bukan path absolut, supaya
        | .env tidak memuat nama pengguna satu mesin tertentu.
        */
        'mock' => [
            'fixture' => ($relative = env('EMPLOYEE_DIRECTORY_MOCK_FIXTURE'))
                ? base_path($relative)
                : database_path('fixtures/employees.json'),
        ],

        /*
        | Pemetaan nama field fixture/CSV (kiri) ke kolom users (kanan).
        | Kiri = nama field API, kanan = kolom users.
        |
        | Field API yang sengaja TIDAK dipetakan karena tidak ada kolom
        | padanannya: id, gender, photo, job_cluster_id, job_cluster, job_level,
        | job_position_id, division_name, proy_unit_name.
        |
        | `username` dan `address` tidak dikirim API ini sama sekali. Username
        | terisi sendiri dari email (lihat normalise()); yang tanpa email akan
        | punya username NULL — kolomnya unique tapi nullable, jadi aman.
        */
        'field_map' => [
            'name' => 'name',
            'email' => 'email',
            'npp' => 'nip',
            'phone_number' => 'phone',
            'job_position' => 'jabatan',
            'active' => 'status',

            // dept_id = kode 2 digit, dept_name = namanya ("Dept. Keuangan").
            // Ini menjawab pertanyaan lama soal kolom `unit`: ia memang
            // pasangan NAMA dari kode departemen, bukan duplikat kode.
            'dept_name' => 'unit',
            'dept_id' => 'kode_departemen',
            'division_id' => 'kode_divisi',
            'proy_unit_id' => 'kode_proyek',

            // Nama untuk dibaca manusia, berdampingan dengan kodenya di atas —
            // bukan pengganti. Layar Profil Saya dulu menampilkan "07", "210",
            // "2107000001" kepada pemilik akunnya sendiri; kodenya tetap
            // disimpan karena itu yang dipakai mencocokkan antarsistem.
            //
            // Nama departemen tidak ada di sini karena `dept_name` sudah
            // dipetakan ke `unit` di atas — menambahkannya lagi hanya
            // menyalin nilai yang sama ke dua kolom.
            'division_name' => 'nama_divisi',
            'proy_unit_name' => 'nama_proyek',
        ],

        // Which mapped column identifies an employee across syncs. NIP is the
        // stable payroll key; email can change when someone marries or moves.
        'match_by' => 'nip',

        /*
        | Second chance when match_by finds nobody. Without it, a single digit of
        | NIP drift between the API and the helpdesk makes the sync treat an
        | existing employee as brand new, then skip them on the email unique
        | index — the feed appears to run while updating nobody.
        |
        | The match key itself is never written from a fallback match: NIP is the
        | identity everything else keys off (including CurrentActor's personas),
        | so a mismatch is reported for a human to settle rather than silently
        | rewritten. Set to null to require an exact match_by hit.
        */
        'fallback_match_by' => 'email',

        /*
        | Raw API status value => our users.status enum. Anything unlisted falls
        | back to 'active' so a new status code never locks people out.
        |
        | API ini mengirim field `active` berisi "Y"/"N" — bukan "AKTIF"/"RESIGN"
        | seperti yang ditebak sebelum spec ada. Ini bukan detail kosmetik:
        | selama "N" tidak terdaftar di sini, ia jatuh ke default 'active', dan
        | setiap pegawai yang sudah keluar tetap dianggap aktif — lengkap dengan
        | helpdesk_access 'enabled' saat akunnya dibuat.
        */
        'status_map' => [
            'Y' => 'active',
            'N' => 'inactive',
        ],

        // Role given to accounts the sync creates. Existing users never have
        // their roles touched — role assignment stays an Admin decision.
        'default_role' => 'Requester',

        // Off by default: an API hiccup returning a short list would otherwise
        // deactivate real employees. Turn on only once the feed is trusted.
        'deactivate_missing' => (bool) env('EMPLOYEE_DIRECTORY_DEACTIVATE_MISSING', false),

        /*
        | What to do when the API sends a mapped field as null/"".
        |
        | false (default) — keep whatever is already on file. Safer while the
        |   feed is sparse, but it makes such a field non-authoritative for that
        |   person: an Admin edit to it will NOT be reverted by a sync. Every
        |   held-back field is counted as "kept_empty" in the run summary so this
        |   never happens invisibly.
        |
        | true — the API is the whole truth; an empty value clears the column.
        |   Only switch this on once the real feed reliably sends every field.
        */
        'overwrite_with_empty' => (bool) env('EMPLOYEE_DIRECTORY_OVERWRITE_WITH_EMPTY', false),
    ],
];
