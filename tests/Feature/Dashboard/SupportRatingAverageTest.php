<?php

declare(strict_types=1);

namespace Tests\Feature\Dashboard;

use App\Models\SupportAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\Concerns\MakesSupportDesks;
use Tests\TestCase;

/**
 * Lencana rating di dashboard Support IT dan Support BPO.
 *
 * Bintang di layar diisi dari `myRating.average`, jadi yang dijaga di sini
 * adalah angkanya: rata-rata SEMUA ulasan untuk tiket yang ditangani petugas
 * itu, bukan ulasan terakhir, dan tanpa ulasan yang dinonaktifkan Admin.
 */
final class SupportRatingAverageTest extends TestCase
{
    use ActsAsRole;
    use MakesSupportDesks;
    use RefreshDatabase;

    private function rated(SupportAgent $agent, int $stars, bool $active = true): void
    {
        $this->deskTicket($agent, [
            'status' => 'Closed',
            'satisfaction_rating' => $stars,
            'rating_active' => $active,
        ]);
    }

    private function dashboardRating(SupportAgent $agent, string $roleKey, string $route): array
    {
        $this->actingAsUserWithRoles($agent->user, $roleKey);

        return $this->get(route($route))->assertOk()->viewData('myRating');
    }

    public function test_satu_ulasan_bintang_tiga_tampil_tiga(): void
    {
        $agent = $this->deskAgent('it', 'Pegawai Dummy');
        $this->rated($agent, 3);

        $this->assertSame(['average' => 3.0, 'count' => 1], $this->dashboardRating($agent, 'support', 'dashboard.support'));
    }

    public function test_rata_rata_mengikuti_semua_ulasan_bukan_yang_terakhir(): void
    {
        $agent = $this->deskAgent('it', 'Pegawai Dummy');
        $this->rated($agent, 3);
        $this->rated($agent, 4);
        $this->rated($agent, 5);
        $this->rated($agent, 5);

        // (3 + 4 + 5 + 5) / 4 = 4.25 → dibulatkan 4.3
        $this->assertSame(['average' => 4.3, 'count' => 4], $this->dashboardRating($agent, 'support', 'dashboard.support'));
    }

    public function test_ulasan_yang_dinonaktifkan_admin_tidak_ikut_dihitung(): void
    {
        $agent = $this->deskAgent('it', 'Agen IT');
        $this->rated($agent, 5);
        $this->rated($agent, 4);
        $this->rated($agent, 1, active: false);

        $this->assertSame(['average' => 4.5, 'count' => 2], $this->dashboardRating($agent, 'support', 'dashboard.support'));
    }

    public function test_ulasan_untuk_petugas_lain_tidak_tercampur(): void
    {
        $agent = $this->deskAgent('it', 'Agen IT');
        $other = $this->deskAgent('it', 'Agen Lain');
        $this->rated($agent, 2);
        $this->rated($other, 5);

        $this->assertSame(['average' => 2.0, 'count' => 1], $this->dashboardRating($agent, 'support', 'dashboard.support'));
    }


    public function test_tanpa_ulasan_rata_rata_kosong(): void
    {
        $agent = $this->deskAgent('it', 'Agen IT');
        $this->deskTicket($agent);

        $this->assertSame(['average' => null, 'count' => 0], $this->dashboardRating($agent, 'support', 'dashboard.support'));
    }
}
