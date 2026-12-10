<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo Sistem Work Order.
 *
 * SEMUA NAMA DI SINI FIKTIF. Data pegawai perusahaan bersifat internal dan
 * wajib disamarkan, jadi nama, NIP, nomor telepon, alamat, dan email di bawah
 * dibuat khusus untuk demo dan pengujian. Email memakai domain example.com
 * (domain cadangan RFC 2606) supaya notifikasi demo tidak pernah sampai ke
 * kotak masuk sungguhan.
 *
 * Lima peran sesuai rancangan penelitian: Requester, Verificator (manajer
 * divisi dan departemen), Approver (manajer TI), Support IT, dan Administrator.
 */
class UserRoleSeeder extends Seeder
{
    private const ROLES = [
        ['name' => 'Requester', 'type' => 'system', 'status' => 'active', 'locked' => false],
        ['name' => 'Verificator', 'type' => 'system', 'status' => 'active', 'locked' => false],
        ['name' => 'Approver', 'type' => 'system', 'status' => 'active', 'locked' => false],
        ['name' => 'Support IT', 'type' => 'system', 'status' => 'active', 'locked' => false],
        ['name' => 'Administrator', 'type' => 'system', 'status' => 'active', 'locked' => false],
    ];

    private const USERS = [
        // Requester
        ['name' => 'Andika Saputra', 'nip' => '90010001', 'email' => 'andika.saputra@example.com', 'phone' => '+6281200010001', 'address' => 'Jl. Contoh Raya No. 1, Jakarta Selatan', 'unit' => 'Dept. Keuangan', 'jabatan' => 'Staf Keuangan', 'kode_departemen' => 'DEPT-KEU', 'kode_divisi' => 'DIV-FIN', 'roles' => ['Requester'], 'status' => 'active'],
        ['name' => 'Bella Kartika', 'nip' => '90010002', 'email' => 'bella.kartika@example.com', 'phone' => '+6281200010002', 'address' => 'Jl. Contoh Raya No. 2, Jakarta Timur', 'unit' => 'Dept. SDM', 'jabatan' => 'Staf SDM', 'kode_departemen' => 'DEPT-SDM', 'kode_divisi' => 'DIV-SDM', 'roles' => ['Requester'], 'status' => 'active'],
        ['name' => 'Citra Maharani', 'nip' => '90010003', 'email' => 'citra.maharani@example.com', 'phone' => '+6281200010003', 'address' => 'Jl. Contoh Raya No. 3, Balikpapan', 'unit' => 'Dept. Operasi', 'jabatan' => 'Site Engineer', 'kode_departemen' => 'DEPT-OPS', 'kode_divisi' => 'DIV-OPS', 'kode_proyek' => 'PRJ-DEMO-01', 'nama_proyek' => 'Proyek Demo Jalan Tol', 'roles' => ['Requester'], 'status' => 'active'],
        ['name' => 'Yuni Astuti', 'nip' => '90010004', 'email' => 'yuni.astuti@example.com', 'phone' => '+6281200010004', 'address' => 'Jl. Contoh Raya No. 4, Depok', 'unit' => 'Dept. Keuangan', 'jabatan' => 'Staf Keuangan', 'kode_departemen' => 'DEPT-KEU', 'kode_divisi' => 'DIV-FIN', 'roles' => ['Requester'], 'status' => 'inactive'],

        // Verificator: manajer divisi dan departemen
        ['name' => 'Dimas Haryanto', 'nip' => '90020001', 'email' => 'dimas.haryanto@example.com', 'phone' => '+6281200020001', 'address' => 'Jl. Contoh Raya No. 5, Jakarta Selatan', 'unit' => 'Dept. Keuangan', 'jabatan' => 'Manajer Dept. Keuangan', 'kode_departemen' => 'DEPT-KEU', 'kode_divisi' => 'DIV-FIN', 'roles' => ['Verificator', 'Requester'], 'status' => 'active'],
        ['name' => 'Erlangga Putra', 'nip' => '90020002', 'email' => 'erlangga.putra@example.com', 'phone' => '+6281200020002', 'address' => 'Jl. Contoh Raya No. 6, Jakarta Pusat', 'unit' => 'Dept. SDM', 'jabatan' => 'Manajer Dept. SDM', 'kode_departemen' => 'DEPT-SDM', 'kode_divisi' => 'DIV-SDM', 'roles' => ['Verificator', 'Requester'], 'status' => 'active'],
        ['name' => 'Fitri Handayani', 'nip' => '90020003', 'email' => 'fitri.handayani@example.com', 'phone' => '+6281200020003', 'address' => 'Jl. Contoh Raya No. 7, Bekasi', 'unit' => 'Dept. Operasi', 'jabatan' => 'Manajer Dept. Operasi', 'kode_departemen' => 'DEPT-OPS', 'kode_divisi' => 'DIV-OPS', 'roles' => ['Verificator', 'Requester'], 'status' => 'active'],

        // Approver: manajer TI
        ['name' => 'Gilang Ramadhan', 'nip' => '90030001', 'email' => 'gilang.ramadhan@example.com', 'phone' => '+6281200030001', 'address' => 'Jl. Contoh Raya No. 8, Jakarta Selatan', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Manajer Teknologi Informasi', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Approver', 'Requester'], 'status' => 'active'],

        // Administrator
        ['name' => 'Hana Pertiwi', 'nip' => '90040001', 'email' => 'hana.pertiwi@example.com', 'phone' => '+6281200040001', 'address' => 'Jl. Contoh Raya No. 9, Jakarta Selatan', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Administrator Sistem', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Administrator', 'Requester'], 'status' => 'active'],

        ['name' => 'Vassell Enha Atthayya', 'nip' => '90040002', 'email' => 'vassellenhaatthayya@gmail.com', 'phone' => '+6281200040002', 'address' => 'Jl. Contoh Raya No. 15, Bandung', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Administrator Sistem', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Administrator', 'Requester'], 'status' => 'active'],

        // Support IT: akun login untuk PIC di ServiceCatalogSeeder::IT_AGENTS
        ['name' => 'Indra Wijaya', 'nip' => '90050001', 'email' => 'indra.wijaya@example.com', 'phone' => '+6281200050001', 'address' => 'Jl. Contoh Raya No. 10, Jakarta Selatan', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Staf Support IT', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Support IT', 'Requester'], 'status' => 'active'],
        ['name' => 'Joko Susilo', 'nip' => '90050002', 'email' => 'joko.susilo@example.com', 'phone' => '+6281200050002', 'address' => 'Jl. Contoh Raya No. 11, Tangerang', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Staf Support IT', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Support IT', 'Requester'], 'status' => 'active'],
        ['name' => 'Kurnia Sari', 'nip' => '90050003', 'email' => 'kurnia.sari@example.com', 'phone' => '+6281200050003', 'address' => 'Jl. Contoh Raya No. 12, Jakarta Barat', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Staf Support IT', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Support IT', 'Requester'], 'status' => 'active'],
        ['name' => 'Lukman Hakim', 'nip' => '90050004', 'email' => 'lukman.hakim@example.com', 'phone' => '+6281200050004', 'address' => 'Jl. Contoh Raya No. 13, Bogor', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Staf Support IT', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Support IT', 'Requester'], 'status' => 'active'],
        ['name' => 'Nadia Putri', 'nip' => '90050005', 'email' => 'nadia.putri@example.com', 'phone' => '+6281200050005', 'address' => 'Jl. Contoh Raya No. 14, Jakarta Utara', 'unit' => 'Biro Teknologi Informasi', 'jabatan' => 'Staf Support IT', 'kode_departemen' => 'DEPT-TI', 'kode_divisi' => 'DIV-TI', 'roles' => ['Support IT', 'Requester'], 'status' => 'active'],
    ];

    public function run(): void
    {
        $roles = collect(self::ROLES)->mapWithKeys(fn ($r) => [$r['name'] => Role::firstOrCreate(['name' => $r['name']], $r)->id]);

        foreach (self::USERS as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'username' => $data['email'],
                    'nip' => $data['nip'],
                    'phone' => $data['phone'],
                    'address' => $data['address'] ?? null,
                    'unit' => $data['unit'],
                    'jabatan' => $data['jabatan'],
                    'kode_departemen' => $data['kode_departemen'] ?? null,
                    'kode_divisi' => $data['kode_divisi'] ?? null,
                    'kode_proyek' => $data['kode_proyek'] ?? null,
                    'nama_proyek' => $data['nama_proyek'] ?? null,
                    'status' => $data['status'],
                    'helpdesk_access' => 'enabled',
                    'last_login_at' => now()->subHours(random_int(1, 48)),
                ]
            );

            $user->roles()->sync(collect($data['roles'])->map(fn ($name) => $roles[$name]));
        }
    }
}
