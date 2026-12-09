<?php

declare(strict_types=1);

namespace Tests\Feature\Discussion;

use App\Models\SlaPolicy;
use App\Models\SupportAgent;
use App\Models\Ticket;
use App\Models\TicketNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

/**
 * Deskripsi Detail dan pesan Forum Diskusi kini berformat (rich text).
 *
 * Layar menampilkan isinya sebagai HTML, jadi yang dikunci di sini adalah
 * penjaganya: yang tersimpan sudah tersaring, editor kosong tidak bisa
 * mengirim gelembung kosong, batas panjang dihitung dari teks (bukan markup),
 * dan notifikasi tidak ikut kebagian tag HTML.
 */
final class RichTextDiscussionTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    public function test_pesan_berformat_tersimpan_dan_skripnya_dibuang(): void
    {
        [$requester, $ticket] = $this->openTicket();

        $this->actingAs($requester)
            ->post(route('requester.tickets.comments.store', $ticket), [
                'message' => '<p><strong>Penting</strong><script>alert(1)</script></p><ul><li><p>langkah</p></li></ul>',
            ])
            ->assertCreated()
            ->assertJsonPath('message', '<p><strong>Penting</strong></p><ul><li><p>langkah</p></li></ul>');

        $this->assertStringNotContainsString('script', $ticket->comments()->first()->getRawOriginal('message'));
    }

    public function test_editor_kosong_tanpa_lampiran_ditolak(): void
    {
        [$requester, $ticket] = $this->openTicket();

        $this->actingAs($requester)
            ->postJson(route('requester.tickets.comments.store', $ticket), ['message' => '<p></p>'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->assertCount(0, $ticket->comments);
    }

    public function test_batas_panjang_dihitung_dari_teks_bukan_markup(): void
    {
        [$requester, $ticket] = $this->openTicket();

        // ±2.750 karakter teks (termasuk pemisah baris), tetapi ±8.750 karakter HTML.
        $isi = str_repeat('<p><strong>abcdefghij</strong></p>', 250);

        $this->actingAs($requester)
            ->post(route('requester.tickets.comments.store', $ticket), ['message' => $isi])
            ->assertCreated();

        $this->actingAs($requester)
            ->postJson(route('requester.tickets.comments.store', $ticket), ['message' => '<p>'.str_repeat('a', 3001).'</p>'])
            ->assertStatus(422);
    }

    public function test_notifikasi_menerima_teks_polos(): void
    {
        [$requester, $ticket, $agentUser] = $this->openTicket();

        $this->actingAs($requester)
            ->post(route('requester.tickets.comments.store', $ticket), ['message' => '<p>Printer <em>masih</em> macet</p>'])
            ->assertCreated();

        $pesan = TicketNotification::query()->where('user_id', $agentUser->id)->latest('id')->value('message');

        $this->assertNotNull($pesan);
        $this->assertStringContainsString('Printer masih macet', $pesan);
        $this->assertStringNotContainsString('<', $pesan);
    }

    public function test_deskripsi_tiket_disaring_saat_disimpan(): void
    {
        [, $ticket] = $this->openTicket();

        $ticket->update(['description' => '<p style="text-align: right" onmouseover="x()">Kanan</p><iframe src="https://x"></iframe>']);

        $this->assertSame('<p style="text-align: right">Kanan</p>', $ticket->fresh()->getRawOriginal('description'));
    }

    public function test_deskripsi_teks_polos_lama_tampil_sebagai_paragraf(): void
    {
        [, $ticket] = $this->openTicket();

        Ticket::query()->whereKey($ticket->id)->toBase()->update(['description' => "Baris satu\n<b>bukan tag</b>"]);

        $this->assertSame('<p>Baris satu<br />&lt;b&gt;bukan tag&lt;/b&gt;</p>', $ticket->fresh()->description);
    }

    /** @return array{0:User,1:Ticket,2:User} */
    private function openTicket(): array
    {
        $requester = User::factory()->create(['status' => 'active', 'helpdesk_access' => 'enabled']);
        $this->actingAsUserWithRoles($requester, 'requester');

        $agentUser = User::factory()->create(['status' => 'active', 'helpdesk_access' => 'enabled']);
        $agent = SupportAgent::create(['name' => $agentUser->name, 'type' => 'bpo', 'is_active' => true, 'user_id' => $agentUser->id]);

        $sla = SlaPolicy::create([
            'policy_name' => 'Uji Rich Text',
            'priority' => 'Medium',
            'service_type' => 'Incident',
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'status' => 'active',
        ]);

        $ticket = Ticket::create([
            'ticket_no' => 'INC-UJI-2026-'.random_int(1000, 9999),
            'title' => 'Tiket uji rich text',
            'requester_name' => $requester->name,
            'requester_id' => $requester->id,
            'assigned_agent_id' => $agent->id,
            'status' => 'In Progress',
            'priority' => 'Medium',
            'sla_policy_id' => $sla->id,
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'response_due_at' => now()->addHours(8),
            'resolution_due_at' => now()->addDays(2),
            'warning_at' => now()->addDay(),
        ]);

        return [$requester, $ticket, $agentUser];
    }
}
