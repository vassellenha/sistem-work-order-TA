<?php

namespace Tests\Feature;

use App\Mail\TicketNotificationMail;
use App\Models\SlaPolicy;
use App\Models\SupportAgent;
use App\Models\Ticket;
use App\Models\TicketNotification;
use App\Models\User;
use App\Support\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Email mirror of the in-app bell (NotificationService::notify() →
 * NotificationMailer). The bell row is the record and must be written no matter
 * what; the email is a copy that only some types earn, so most of these tests
 * assert the two halves independently — a notification that sends no email
 * still has to exist in the bell.
 */
class NotificationEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Pinned rather than inherited from config/notifications.php: these
        // tests are about the mechanism, and should not start failing the day
        // someone decides ticket_resolved no longer deserves an email.
        config([
            'notifications.email.enabled' => true,
            'notifications.email.types' => ['ticket_resolved'],
        ]);
    }

    public function test_tipe_dalam_allowlist_dikirim_ke_alamat_penerima(): void
    {
        $user = $this->activeUser('penerima@example.com');
        $ticket = $this->ticket();

        NotificationService::notify($user, 'requester', $ticket, 'ticket_resolved', 'Tiket Diselesaikan', 'Tiket sudah selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->hasTo('penerima@example.com')
            && $mail->ticket->is($ticket)
            && $mail->body === 'Tiket sudah selesai.');
    }

    public function test_tipe_di_luar_allowlist_hanya_membunyikan_lonceng(): void
    {
        $user = $this->activeUser();

        NotificationService::notify($user, 'requester', $this->ticket(), 'discussion_message', 'Pesan Baru', 'Ada balasan.');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('ticket_notifications', 1);
    }

    public function test_kill_switch_mematikan_email_tanpa_mematikan_lonceng(): void
    {
        config(['notifications.email.enabled' => false]);
        $user = $this->activeUser();

        NotificationService::notify($user, 'requester', $this->ticket(), 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('ticket_notifications', 1);
    }

    /**
     * Someone who has left the company keeps their bell history — it is part of
     * the ticket's record — but the company should stop mailing an address it
     * no longer controls.
     */
    public function test_user_nonaktif_tidak_dikirimi_email_tapi_lonceng_tetap_tercatat(): void
    {
        $user = $this->activeUser('keluar@example.com');
        $user->update(['status' => 'inactive']);

        NotificationService::notify($user, 'requester', $this->ticket(), 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('ticket_notifications', 1);
    }

    /**
     * `users.email` is NOT NULL, but nothing stops it being blank — the column
     * is filled from the company employee API (EmployeeSync), and a record with
     * no address there arrives as an empty string, not as a missing row.
     */
    public function test_user_tanpa_alamat_email_dilewati_tanpa_error(): void
    {
        $user = $this->activeUser();
        $user->forceFill(['email' => ''])->save();

        $notification = NotificationService::notify($user, 'requester', $this->ticket(), 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertNothingSent();
        $this->assertInstanceOf(TicketNotification::class, $notification->fresh());
    }


    public function test_tautan_mengarah_ke_halaman_sesuai_peran_penerima_pada_tiket(): void
    {
        $requester = $this->activeUser('requester@example.com');
        $approver = $this->activeUser('approver@example.com');
        $agentUser = $this->activeUser('agent@example.com');
        $agent = SupportAgent::create([
            'name' => 'Agent BPO', 'type' => 'it', 'is_active' => true, 'user_id' => $agentUser->id,
        ]);

        $ticket = $this->ticket([
            'requester_id' => $requester->id,
            'approver_id' => $approver->id,
            'assigned_agent_id' => $agent->id,
        ]);

        foreach ([
            [$requester, route('requester.tickets.show', $ticket)],
            [$approver, route('approver.tickets.show', $ticket)],
            [$agentUser, route('support.tickets.show', $ticket)],
        ] as [$user, $expected]) {
            NotificationService::notify($user, 'requester', $ticket, 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

            Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->hasTo($user->email) && $mail->actionUrl === $expected);
        }
    }

    /**
     * A rating teguran carries no ticket at all, and an outsider has no ticket
     * page to be sent to — both must land somewhere real rather than on a 403
     * or a broken route() call.
     */
    public function test_penerima_tanpa_peran_pada_tiket_diarahkan_ke_portal(): void
    {
        $outsider = $this->activeUser('orang-lain@example.com');

        NotificationService::notify($outsider, 'requester', $this->ticket(), 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->actionUrl === route('portal.index'));
    }

    /**
     * Server produksi hanya dikenal lewat IP internal (APP_URL), sedangkan
     * pengguna membuka helpdesk lewat Portal SSO. Email dikirim dari antrean,
     * jauh dari browser dan proxy portal, jadi alamatnya harus sudah benar
     * sejak dibentuk — tidak ada yang akan menulis ulangnya.
     */
    public function test_tautan_email_memakai_alamat_portal_sinta_bila_disetel(): void
    {
        config(['helpdesk.public_url' => 'https://portal-sso.example.com/index.php/remote/new_remote/72//']);

        $requester = $this->activeUser('requester@example.com');
        $ticket = $this->ticket(['requester_id' => $requester->id]);

        NotificationService::notify($requester, 'requester', $ticket, 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->actionUrl
            === "https://portal-sso.example.com/index.php/remote/new_remote/72//requester/tickets/{$ticket->ticket_no}");
    }

    public function test_tautan_portal_tanpa_peran_juga_memakai_alamat_sinta(): void
    {
        config(['helpdesk.public_url' => 'https://portal-sso.example.com/index.php/remote/new_remote/72//']);

        NotificationService::notify($this->activeUser('orang-lain@example.com'), 'requester', $this->ticket(), 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => str_starts_with($mail->actionUrl, 'https://portal-sso.example.com/index.php/remote/new_remote/72//')
            && ! str_contains($mail->actionUrl, '192.168.'));
    }

    public function test_alamat_publik_tanpa_garis_miring_penutup_tetap_tersambung_benar(): void
    {
        config(['helpdesk.public_url' => 'https://helpdesk.example.com']);

        $requester = $this->activeUser('requester@example.com');
        $ticket = $this->ticket(['requester_id' => $requester->id]);

        NotificationService::notify($requester, 'requester', $ticket, 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->actionUrl
            === "https://helpdesk.example.com/requester/tickets/{$ticket->ticket_no}");
    }

    public function test_subjek_email_memuat_nomor_tiket(): void
    {
        $user = $this->activeUser();
        $ticket = $this->ticket();

        NotificationService::notify($user, 'requester', $ticket, 'ticket_resolved', 'Tiket Diselesaikan', 'Selesai.');

        Mail::assertSent(TicketNotificationMail::class, fn (TicketNotificationMail $mail) => $mail->envelope()->subject === "Tiket Diselesaikan · Tiket {$ticket->ticket_no}");
    }

    /**
     * Mail::fake() intercepts the mailable before the view is ever compiled, so
     * every assertion above would still pass with a broken Blade template.
     * These two render it for real — including the branch where there is no
     * ticket, which the ticket-detail table must not try to read through.
     */
    public function test_template_dirender_lengkap_untuk_notifikasi_bertiket(): void
    {
        $ticket = $this->ticket();

        $html = (new TicketNotificationMail(
            recipientName: 'Andika Saputra',
            title: 'Tiket Diselesaikan',
            body: 'Tiket sudah selesai.',
            ticket: $ticket,
            actionUrl: 'https://helpdesk.example.com/requester/tickets/1',
        ))->render();

        $this->assertStringContainsString('Andika Saputra', $html);
        $this->assertStringContainsString($ticket->ticket_no, $html);
        $this->assertStringContainsString('https://helpdesk.example.com/requester/tickets/1', $html);
        $this->assertStringContainsString('Buka Tiket', $html);
    }

    public function test_template_dirender_tanpa_tiket(): void
    {
        $html = (new TicketNotificationMail(
            recipientName: 'Andika Saputra',
            title: 'Pengingat Sistem',
            body: 'Ada pembaruan untuk Anda.',
            ticket: null,
            actionUrl: 'https://helpdesk.example.com',
        ))->render();

        $this->assertStringContainsString('Ada pembaruan untuk Anda.', $html);
        $this->assertStringContainsString('Buka Sistem Work Order', $html);
        $this->assertStringNotContainsString('No. Tiket', $html);
    }

    private function activeUser(?string $email = null): User
    {
        return User::factory()->create([
            'email' => $email ?? 'uji'.random_int(1000, 9999).'@example.com',
            'status' => 'active',
            'helpdesk_access' => 'enabled',
        ]);
    }

    /** @param array<string,mixed> $attributes */
    private function ticket(array $attributes = []): Ticket
    {
        $now = Carbon::now();

        return Ticket::create(array_merge([
            'ticket_no' => 'INC-UJI-2026-'.random_int(1000, 9999),
            'title' => 'Tiket uji notifikasi email',
            'requester_name' => 'Andika Saputra',
            'status' => 'Resolved',
            'priority' => 'Medium',
            'sla_policy_id' => $this->slaPolicyId(),
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'response_due_at' => $now->clone()->addHours(8),
            'resolution_due_at' => $now->clone()->addDays(2),
            'warning_at' => $now->clone()->addDays(1),
        ], $attributes));
    }

    private ?int $slaPolicyId = null;

    private function slaPolicyId(): int
    {
        return $this->slaPolicyId ??= SlaPolicy::create([
            'policy_name' => 'Uji Notifikasi Email',
            'priority' => 'Medium',
            'service_type' => 'Incident',
            'response_time_minutes' => 480,
            'resolution_time_minutes' => 2880,
            'warning_threshold_percent' => 80,
            'status' => 'active',
        ])->id;
    }
}
