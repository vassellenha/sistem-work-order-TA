<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\IssueCategory;
use App\Models\Role;
use App\Models\ServiceCatalogService;
use App\Models\ServiceCatalogSubcategory;
use App\Models\ServiceCatalogSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

/**
 * Layar Service Catalog harus mengirim bahan yang dibutuhkan tab Subkategori:
 * daftar Team Lead BPO yang boleh dipilih, dan keadaan penugasan tiap
 * Subkategori.
 *
 * Daftar pilihannya disaring di server, bukan di React. Nama yang muncul di
 * dropdown adalah janji bahwa orang itu bisa dipasang; kalau daftarnya memuat
 * orang yang kemudian ditolak validasi, Admin baru tahu setelah menekan
 * simpan — dan pesannya tidak menjelaskan kenapa nama itu ditawarkan sejak
 * awal.
 */
final class ServiceCatalogPropsTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;




    private function userDenganRole(string $nama, string $role): User
    {
        $row = Role::firstOrCreate(['name' => $role], ['type' => 'system', 'status' => 'active']);

        $user = User::factory()->create([
            'name' => $nama,
            'status' => 'active',
            'helpdesk_access' => 'enabled',
        ]);
        $user->roles()->syncWithoutDetaching([$row->id]);

        return $user;
    }

    private function subjek(ServiceCatalogSubcategory $sub, bool $aktif): ServiceCatalogSubject
    {
        return ServiceCatalogSubject::create([
            'issue_category_id' => IssueCategory::firstOrCreate(['name' => 'Incident'])->id,
            'service_id' => $sub->service_id,
            'subcategory_id' => $sub->id,
            'name' => 'Subjek '.random_int(1000, 9999),
            'requires_approval' => false,
            'support_level' => 1,
            'is_active' => $aktif,
        ]);
    }
}
