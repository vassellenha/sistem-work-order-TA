<?php

namespace Database\Seeders;

use App\Models\IssueCategory;
use App\Models\ServiceCatalogService;
use App\Models\ServiceCatalogSubcategory;
use App\Models\ServiceCatalogSubject;
use App\Models\SupportAgent;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Service Catalog demo: Issue Category → Layanan → Sub Category → Subject.
 *
 * Isinya diturunkan dari daftar layanan perusahaan, dengan NAMA APLIKASI
 * INTERNAL DISAMARKAN menjadi nama fungsional atau nama dummy ("APLIKASI
 * INTERNAL 01" dan seterusnya), karena nama aplikasi bersifat internal.
 * Layanan umum seperti SAP, VPN, NETWORK, dan PERANGKAT tetap memakai nama
 * aslinya karena bukan informasi internal.
 *
 * Setiap Subject mendapat satu PIC Support IT secara bergiliran dan nilai
 * `requires_approval` dari CSV. Access Request wajib approval, kecuali Reset
 * Password dan Aktivasi/Unlock akun.
 *
 * Semua penulisan memakai firstOrCreate, jadi seeder ini aman dijalankan ulang.
 */
class ServiceCatalogSeeder extends Seeder
{
    /** PIC Support IT. Akun loginnya dibuat UserRoleSeeder (dijalankan lebih dulu). */
    private const IT_AGENTS = [
        'Indra Wijaya' => 'indra.wijaya@example.com',
        'Joko Susilo' => 'joko.susilo@example.com',
        'Kurnia Sari' => 'kurnia.sari@example.com',
        'Lukman Hakim' => 'lukman.hakim@example.com',
        'Nadia Putri' => 'nadia.putri@example.com',
    ];

    /**
     * Daftar aplikasi lain milik perusahaan yang belum punya definisi Subject.
     * Tetap muncul di pemilih Layanan pada formulir tiket, dengan Sub Category
     * jatuh ke "Other" (lihat NewTicketModal.jsx). Nama aslinya disamarkan.
     */
    private const MASTER_APPLICATIONS = [
        'APLIKASI INTERNAL 01', 'APLIKASI INTERNAL 02', 'APLIKASI INTERNAL 03', 'APLIKASI INTERNAL 04',
        'APLIKASI INTERNAL 05', 'APLIKASI INTERNAL 06', 'APLIKASI INTERNAL 07', 'APLIKASI INTERNAL 08',
        'APLIKASI INTERNAL 09', 'APLIKASI INTERNAL 10', 'Asset Management System', 'CRM', 'HRIS', 'KMS',
    ];

    public function run(): void
    {
        foreach (self::MASTER_APPLICATIONS as $name) {
            ServiceCatalogService::firstOrCreate(['name' => $name]);
        }

        $issueCategories = collect(['Incident', 'Service Request', 'Access Request'])
            ->mapWithKeys(fn ($name) => [$name => IssueCategory::firstOrCreate(['name' => $name])->id]);

        $itAgentIds = collect(self::IT_AGENTS)->map(function (string $email, string $name) {
            return SupportAgent::updateOrCreate(
                ['name' => $name, 'type' => 'it'],
                ['email' => $email, 'is_active' => true, 'user_id' => User::where('email', $email)->value('id')],
            )->id;
        })->values();

        $cursor = 0;

        $handle = fopen(database_path('seeders/data/service_catalog.csv'), 'r');
        $header = fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);

            $service = ServiceCatalogService::firstOrCreate(['name' => $data['layanan']]);
            $subcategory = ServiceCatalogSubcategory::firstOrCreate([
                'service_id' => $service->id,
                'name' => $data['subcategory'],
            ]);

            ServiceCatalogSubject::firstOrCreate(
                [
                    'issue_category_id' => $issueCategories[$data['issue_category']],
                    'subcategory_id' => $subcategory->id,
                    'name' => $data['subject'],
                ],
                [
                    'service_id' => $service->id,
                    'requires_approval' => (bool) $data['requires_approval'],
                    'it_agent_id' => $itAgentIds[$cursor++ % $itAgentIds->count()],
                    'is_active' => true,
                ]
            );
        }

        fclose($handle);
    }
}
