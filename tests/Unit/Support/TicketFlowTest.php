<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Models\SlaPolicy;
use App\Models\SupportAgent;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\User;
use App\Support\TicketFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Riwayat Status mengikuti alur Sistem Work Order:
 * Requester → Verificator → Approver → Support IT → Selesai.
 *
 * Tiket tanpa kewajiban approval menampilkan satu tahap "Tanpa Approval".
 */
class TicketFlowTest extends TestCase
{
    use RefreshDatabase;

    /** Kunci stage, terurut — bentuk inilah yang dibaca TicketFlow.jsx. */
    private function keys(Ticket $ticket): array
    {
        return array_column(TicketFlow::stages($ticket)['stages'], 'key');
    }

    private function stage(Ticket $ticket, string $key): array
    {
        $stages = collect(TicketFlow::stages($ticket)['stages'])->keyBy('key');

        $this->assertTrue($stages->has($key), "Stage '{$key}' tidak ada. Yang ada: ".implode(', ', $stages->keys()->all()));

        return $stages->get($key);
    }

    public function test_tiket_tanpa_approval_langsung_ke_support_it(): void
    {
        $agent = $this->agent('Lukman Hakim');
        $ticket = $this->ticket(['status' => 'In Progress', 'assigned_agent_id' => $agent->id]);

        $this->assertSame(['requester', 'approval', 'support_it', 'done'], $this->keys($ticket));
        $this->assertSame('done', $this->stage($ticket, 'approval')['state']);
        $this->assertSame('Lukman Hakim', $this->stage($ticket, 'support_it')['by']);
        $this->assertSame('current', $this->stage($ticket, 'support_it')['state']);
    }

    public function test_tiket_wajib_approval_punya_tahap_verificator_dan_approver(): void
    {
        [$verificator, $approver] = $this->deciders();
        $ticket = $this->ticket([
            'status' => 'Waiting for Approval',
            'approval_stage' => 'verification',
            'verificator_id' => $verificator->id,
            'approver_id' => $approver->id,
        ]);

        $this->assertSame(['requester', 'verificator', 'approver', 'support_it', 'done'], $this->keys($ticket));
        $this->assertSame('current', $this->stage($ticket, 'verificator')['state']);
        $this->assertSame('pending', $this->stage($ticket, 'approver')['state']);
        $this->assertSame('Dimas Haryanto', $this->stage($ticket, 'verificator')['by']);
        $this->assertNull($this->stage($ticket, 'support_it')['by']);
    }

    public function test_setelah_lolos_verifikasi_giliran_approver(): void
    {
        [$verificator, $approver] = $this->deciders();
        $ticket = $this->ticket([
            'status' => 'Waiting for Approval',
            'approval_stage' => 'approval',
            'verificator_id' => $verificator->id,
            'approver_id' => $approver->id,
        ]);
        $this->decision($ticket, $verificator, 'verification', 'approved');

        $this->assertSame('done', $this->stage($ticket->fresh(), 'verificator')['state']);
        $this->assertSame('current', $this->stage($ticket->fresh(), 'approver')['state']);
    }

    public function test_penolakan_approver_ditandai_di_tahap_approver(): void
    {
        [$verificator, $approver] = $this->deciders();
        $ticket = $this->ticket([
            'status' => 'Rejected',
            'verificator_id' => $verificator->id,
            'approver_id' => $approver->id,
        ]);
        $this->decision($ticket, $verificator, 'verification', 'approved', Carbon::now()->subMinutes(5));
        $this->decision($ticket, $approver, 'approval', 'rejected');

        $fresh = $ticket->fresh();
        $this->assertSame('done', $this->stage($fresh, 'verificator')['state']);
        $this->assertSame('rejected', $this->stage($fresh, 'approver')['state']);
    }

    public function test_permintaan_perbaikan_verificator_ditandai_di_tahap_verificator(): void
    {
        [$verificator, $approver] = $this->deciders();
        $ticket = $this->ticket([
            'status' => 'Returned',
            'verificator_id' => $verificator->id,
            'approver_id' => $approver->id,
        ]);
        $this->decision($ticket, $verificator, 'verification', 'revision_requested');

        $fresh = $ticket->fresh();
        $this->assertSame('returned', $this->stage($fresh, 'verificator')['state']);
        $this->assertSame('pending', $this->stage($fresh, 'approver')['state']);
        $this->assertSame('current', $this->stage($fresh, 'requester')['state']);
    }

    public function test_tiket_broadcast_yang_belum_diklaim_menyebut_belum_ada_pic(): void
    {
        $ticket = $this->ticket(['status' => 'Open', 'assigned_agent_id' => null]);

        $this->assertSame(__('flow.no_pic'), $this->stage($ticket, 'support_it')['by']);
    }

    /** @return array{0: User, 1: User} */
    private function deciders(): array
    {
        return [
            User::factory()->create(['name' => 'Dimas Haryanto']),
            User::factory()->create(['name' => 'Gilang Ramadhan']),
        ];
    }

    private function decision(Ticket $ticket, User $by, string $stage, string $decision, ?Carbon $at = null): void
    {
        $row = TicketApproval::create([
            'ticket_id' => $ticket->id,
            'approver_id' => $by->id,
            'stage' => $stage,
            'decision' => $decision,
            'note' => 'Catatan uji',
        ]);

        if ($at) {
            $row->forceFill(['created_at' => $at])->save();
        }
    }

    private function agent(string $name): SupportAgent
    {
        $user = User::factory()->create(['name' => $name]);

        return SupportAgent::create(['name' => $name, 'type' => 'it', 'is_active' => true, 'user_id' => $user->id]);
    }

    /** @param array<string,mixed> $overrides */
    private function ticket(array $overrides): Ticket
    {
        $now = Carbon::now();

        return Ticket::create(array_merge([
            'ticket_no' => 'INC-UJI-2026-'.random_int(1000, 9999),
            'title' => 'Tiket uji riwayat status',
            'requester_name' => 'Andika Saputra',
            'status' => 'In Progress',
            'priority' => 'Medium',
            'sla_policy_id' => $this->slaPolicyId(),
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'response_due_at' => $now->clone()->addHours(8),
            'resolution_due_at' => $now->clone()->addDays(2),
            'warning_at' => $now->clone()->addDays(1),
        ], $overrides));
    }

    private ?int $slaPolicyId = null;

    private function slaPolicyId(): int
    {
        return $this->slaPolicyId ??= SlaPolicy::create([
            'policy_name' => 'Uji Riwayat Status',
            'priority' => 'Medium',
            'service_type' => 'Incident',
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'status' => 'active',
        ])->id;
    }
}
