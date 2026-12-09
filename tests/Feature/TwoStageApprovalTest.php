<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

/**
 * Alur persetujuan dua tahap pada proposal TA:
 * Requester → Verificator → Approver → Support IT.
 */
final class TwoStageApprovalTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private function ticketAt(string $stage, User $verificator, User $approver): Ticket
    {
        $policy = SlaPolicy::firstOrCreate(['policy_name' => 'Uji Dua Tahap'], [
            'priority' => 'Medium', 'service_type' => 'Incident',
            'response_time_minutes' => 480, 'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80, 'status' => 'active',
        ]);

        return Ticket::create([
            'ticket_no' => 'INC-UJI-2026-'.random_int(1000, 9999),
            'title' => 'Tiket uji dua tahap',
            'requester_name' => 'Andika Saputra',
            'status' => 'Waiting for Approval',
            'approval_stage' => $stage,
            'verificator_id' => $verificator->id,
            'approver_id' => $approver->id,
            'priority' => 'Medium',
            'sla_policy_id' => $policy->id,
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'response_due_at' => now()->addHours(8),
            'resolution_due_at' => now()->addDays(2),
            'warning_at' => now()->addDay(),
        ]);
    }

    private function person(): User
    {
        return User::factory()->create(['status' => 'active', 'helpdesk_access' => 'enabled']);
    }

    /** @return array{0: User, 1: User} */
    private function pair(): array
    {
        return [$this->person(), $this->person()];
    }

    public function test_verificator_menyetujui_tiket_lanjut_ke_approver(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('verification', $v, $a);

        $this->actingAsUserWithRoles($v, 'verificator');
        $this->postJson(route('verificator.tickets.decide', $ticket), ['decision' => 'approved', 'note' => 'Data lengkap.'])
            ->assertOk();

        $ticket->refresh();
        $this->assertSame('Waiting for Approval', $ticket->status);
        $this->assertSame('approval', $ticket->approval_stage);
        $this->assertSame('verification', TicketApproval::where('ticket_id', $ticket->id)->value('stage'));
    }

    public function test_approver_menyetujui_tiket_menjadi_open_untuk_support_it(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('approval', $v, $a);

        $this->actingAsUserWithRoles($a, 'approver');
        $this->postJson(route('approver.tickets.decide', $ticket), ['decision' => 'approved', 'note' => 'Silakan diproses.'])
            ->assertOk();

        $ticket->refresh();
        $this->assertSame('Open', $ticket->status);
        $this->assertNull($ticket->approval_stage);
    }

    public function test_penolakan_di_tiap_tahap_mengakhiri_tiket(): void
    {
        [$v, $a] = $this->pair();
        $t1 = $this->ticketAt('verification', $v, $a);
        $this->actingAsUserWithRoles($v, 'verificator');
        $this->postJson(route('verificator.tickets.decide', $t1), ['decision' => 'rejected', 'note' => 'Tidak sesuai.'])->assertOk();
        $this->assertSame('Rejected', $t1->fresh()->status);

        $t2 = $this->ticketAt('approval', $v, $a);
        $this->actingAsUserWithRoles($a, 'approver');
        $this->postJson(route('approver.tickets.decide', $t2), ['decision' => 'rejected', 'note' => 'Ditolak.'])->assertOk();
        $this->assertSame('Rejected', $t2->fresh()->status);
    }

    public function test_minta_perbaikan_mengembalikan_tiket_ke_requester(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('verification', $v, $a);

        $this->actingAsUserWithRoles($v, 'verificator');
        $this->postJson(route('verificator.tickets.decide', $ticket), ['decision' => 'revision_requested', 'note' => 'Lengkapi lampiran.'])
            ->assertOk();

        $this->assertSame('Returned', $ticket->fresh()->status);
    }

    public function test_catatan_wajib_diisi(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('verification', $v, $a);

        $this->actingAsUserWithRoles($v, 'verificator');
        $this->postJson(route('verificator.tickets.decide', $ticket), ['decision' => 'approved'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['note']);
    }

    public function test_approver_tidak_bisa_memutuskan_sebelum_verifikasi(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('verification', $v, $a);

        $this->actingAsUserWithRoles($a, 'approver');
        $this->postJson(route('approver.tickets.decide', $ticket), ['decision' => 'approved', 'note' => 'Coba.'])
            ->assertForbidden();

        $this->assertSame('verification', $ticket->fresh()->approval_stage);
    }

    public function test_verificator_lain_tidak_boleh_memutuskan_tiket_bukan_miliknya(): void
    {
        [$v, $a] = $this->pair();
        $ticket = $this->ticketAt('verification', $v, $a);

        $this->actingAsUserWithRoles($this->person(), 'verificator');
        $this->postJson(route('verificator.tickets.decide', $ticket), ['decision' => 'approved', 'note' => 'Coba.'])
            ->assertForbidden();
    }
}
