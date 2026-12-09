<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Models\SlaPolicy;
use App\Models\SupportAgent;
use App\Models\Ticket;
use App\Support\TicketPeople;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Panel "Orang Terkait" hanya berisi PIC Support IT yang memegang tiket. */
final class TicketPeopleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pic_yang_memegang_tiket_disebut_sebagai_support_it(): void
    {
        $agent = SupportAgent::create(['name' => 'Lukman Hakim', 'type' => 'it', 'is_active' => true]);

        $orang = TicketPeople::supportAgents($this->ticket($agent));

        $this->assertCount(1, $orang);
        $this->assertSame('Lukman Hakim', $orang[0]['name']);
        $this->assertSame('Support IT', $orang[0]['role']);
    }

    public function test_tiket_tanpa_pic_menghasilkan_daftar_kosong(): void
    {
        $this->assertSame([], TicketPeople::supportAgents($this->ticket(null)));
    }

    private function ticket(?SupportAgent $agent): Ticket
    {
        $policy = SlaPolicy::create([
            'policy_name' => 'Uji Orang Terkait', 'priority' => 'Medium', 'service_type' => 'Incident',
            'response_time_minutes' => 480, 'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80, 'status' => 'active',
        ]);

        return Ticket::create([
            'ticket_no' => 'AR-UJI-2026-'.random_int(1000, 9999),
            'title' => 'Tiket uji panel Orang Terkait',
            'requester_name' => 'Andika Saputra',
            'status' => 'In Progress',
            'priority' => 'Medium',
            'assigned_agent_id' => $agent?->id,
            'sla_policy_id' => $policy->id,
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'response_due_at' => now()->addHours(8),
            'resolution_due_at' => now()->addDays(2),
            'warning_at' => now()->addDay(),
        ])->fresh();
    }
}
