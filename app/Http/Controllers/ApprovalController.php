<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketComment;
use App\Models\TicketNotification;
use App\Models\User;
use App\Support\ApprovalRouting;
use App\Support\CurrentActor;
use App\Support\DashboardPeriod;
use App\Support\NotificationService;
use App\Support\PriorityRegistry;
use App\Support\TicketDiscussion;
use App\Support\TicketFlow;
use App\Support\TicketPeople;
use App\Support\TicketTimeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    private const DECISION_LABELS = [
        'approved' => 'Disetujui',
        'revision_requested' => 'Minta Perbaikan',
        'rejected' => 'Ditolak',
    ];

    /**
     * "Approval Inbox" — the approver's dashboard: queue metrics, this
     * month's priority mix of the pending queue, a 6-week decision trend,
     * and the sortable/filterable table of tickets still waiting on them.
     */
    public function inbox(): View
    {
        $approver = $this->actor();

        $pending = $this->pendingQuery($approver)
            ->with('requester')
            ->get();

        $decisions = $this->decisionsQuery($approver)->get();
        $now = Carbon::now();
        $thisMonth = $decisions->filter(fn (TicketApproval $d) => $d->created_at->isSameMonth($now) && $d->created_at->isSameYear($now));

        $oldestPending = $pending->min('created_at');
        $waitingLongest = $oldestPending ? $this->formatWaitDuration((int) $oldestPending->diffInMinutes($now)) : '—';

        $priorityDistribution = collect(PriorityRegistry::all())
            ->map(function (string $priority) use ($pending) {
                $count = $pending->where('priority', $priority)->count();

                return [
                    'priority' => $priority,
                    'count' => $count,
                    'pct' => $pending->count() > 0 ? (int) round($count / $pending->count() * 100) : 0,
                ];
            })
            ->values();

        $dominant = $priorityDistribution->sortByDesc('pct')->first();

        return view('approver.inbox', [
            'role' => $this->desk(),
            'stage' => $this->stage(),
            'currentUser' => $this->currentUserPayload($approver),
            'notifications' => $this->notifications($approver),
            'metrics' => [
                'waitingApproval' => $pending->count(),
                'waitingLongest' => $waitingLongest,
                'approvedThisMonth' => $thisMonth->where('decision', 'approved')->count(),
                'rejectedThisMonth' => $thisMonth->where('decision', 'rejected')->count(),
            ],
            'priorityDistribution' => $priorityDistribution,
            'priorityTotal' => $pending->count(),
            'priorityHighlight' => $dominant && $dominant['count'] > 0
                ? "{$dominant['priority']} mendominasi antrean bulan ini ({$dominant['pct']}%) — prioritaskan tiket kategori ini saat meninjau inbox."
                : 'Belum ada tiket menunggu bulan ini.',
            'decisionTrend' => $this->decisionTrendByWeek($approver),
            /*
             | Ringkasan per periode — Minggu / Bulan / Tahun, mengikuti
             | dashboard Support dan Requester.
             |
             | Antrean dibatasi menurut created_at tiket, sedangkan tren
             | dibatasi menurut kapan KEPUTUSANNYA diambil. Dua sumbu waktu yang
             | berbeda, dan memang harus berbeda: "berapa yang masuk minggu ini"
             | dan "berapa yang saya putuskan minggu ini" adalah dua pertanyaan
             | terpisah, dan menyamakannya akan membuat keputusan atas tiket
             | lama hilang dari grafik.
             */
            'periods' => $this->periodSummaries($approver, $pending),
            'pending' => $pending->map(fn (Ticket $t) => $this->presentPendingRow($t))->values(),
        ]);
    }

    /**
     * "My Tickets" — every ticket ever routed to this approver, decided or
     * not. Tickets they've already acted on are shown with that decision;
     * a ticket that just landed and is still "Waiting for Approval" (never
     * decided yet) would otherwise vanish from this page entirely — it only
     * has TicketApproval rows once a decision exists — so those are merged
     * in separately as "Menunggu Keputusan" rows. Without this, a brand new
     * pending ticket only ever showed up in the Approval Inbox notification,
     * never here, which reads as the ticket having gone missing.
     */
    public function history(): View
    {
        $approver = $this->actor();

        $decisionsByTicket = $this->decisionsQuery($approver)
            ->orderBy('created_at')
            ->get()
            ->groupBy('ticket_id')
            ->map(fn (Collection $g) => $g->last());

        $decidedTickets = Ticket::whereIn('id', $decisionsByTicket->keys())->get()->keyBy('id');

        $decidedRows = $decisionsByTicket->map(function (TicketApproval $d) use ($decidedTickets) {
            $t = $decidedTickets[$d->ticket_id];

            return [
                'id' => $t->ticket_no,
                'title' => $t->title,
                'service' => trim(($t->service_name ?? '').($t->subcategory_name ? ' · '.$t->subcategory_name : '')) ?: '—',
                'layanan' => $t->service_name ?? '—',
                'subCategory' => $t->subcategory_name ?? '—',
                'issueCategory' => $t->issue_category ?? $t->category ?? '—',
                'priority' => $t->priority,
                'status' => $t->status,
                'decision' => $d->decision,
                'decisionLabel' => self::DECISION_LABELS[$d->decision] ?? $d->decision,
                'note' => $d->note,
                'forwardedTo' => $d->forwarded_to ?? '—',
                'at' => $d->created_at->translatedFormat('j M Y · H:i'),
                'createdAt' => $d->created_at->toIso8601String(),
                'href' => route($this->desk().'.tickets.show', $t),
            ];
        });

        $pendingTickets = $this->pendingQuery($approver)
            ->whereNotIn('id', $decisionsByTicket->keys())
            ->get();

        $pendingRows = $pendingTickets->map(fn (Ticket $t) => [
            'id' => $t->ticket_no,
            'title' => $t->title,
            'service' => trim(($t->service_name ?? '').($t->subcategory_name ? ' · '.$t->subcategory_name : '')) ?: '—',
            'layanan' => $t->service_name ?? '—',
            'subCategory' => $t->subcategory_name ?? '—',
            'issueCategory' => $t->issue_category ?? $t->category ?? '—',
            'priority' => $t->priority,
            'status' => $t->status,
            'decision' => 'pending',
            'decisionLabel' => 'Menunggu Keputusan',
            'note' => '—',
            'forwardedTo' => '—',
            'at' => $t->created_at->translatedFormat('j M Y · H:i'),
            'createdAt' => $t->created_at->toIso8601String(),
            'href' => route($this->desk().'.tickets.show', $t),
        ]);

        $rows = $decidedRows->concat($pendingRows)->sortByDesc('createdAt')->values();

        $tickets = $decidedTickets->union($pendingTickets->keyBy('id'));

        $counts = [
            'Total' => $tickets->count(),
            'Open' => $tickets->where('status', 'Open')->count(),
            'In Progress' => $tickets->whereIn('status', ['Assigned', 'In Progress', 'Waiting for Response'])->count(),
            'Resolved' => $tickets->where('status', 'Resolved')->count(),
            'Closed' => $tickets->whereIn('status', ['Closed', 'Completed'])->count(),
            'Rejected' => $tickets->where('status', 'Rejected')->count(),
            'Waiting for Approval' => $tickets->where('status', 'Waiting for Approval')->count(),
        ];

        return view('approver.history', [
            'role' => $this->desk(),
            'stage' => $this->stage(),
            'currentUser' => $this->currentUserPayload($approver),
            'notifications' => $this->notifications($approver),
            'counts' => $counts,
            'rows' => $rows,
        ]);
    }

    public function show(Ticket $ticket): View
    {
        $approver = $this->actor();
        abort_unless($this->owns($ticket, $approver), 403);

        $ticket->load(['requester', 'verificator', 'approver', 'assignedAgent', 'catalogSubject.itAgent', 'comments', 'attachments']);
        $lastDecision = TicketApproval::where('ticket_id', $ticket->id)->where('approver_id', $approver->id)->where('stage', $this->stage())->latest('created_at')->first();

        return view('approver.ticket-detail', [
            'role' => $this->desk(),
            'stage' => $this->stage(),
            'currentUser' => $this->currentUserPayload($approver),
            // Identitas pembaca — dipakai layar untuk memutuskan gelembung mana
            // miliknya sendiri di Forum Diskusi. Dipisah dari payload header
            // yang tidak membawa id. Lihat lib/discussion.js.
            'viewer' => ['id' => $approver->id, 'name' => $approver->name],
            'notifications' => $this->notifications($approver),
            'ticket' => $this->presentTicket($ticket, $lastDecision),
            'comments' => $ticket->comments->map(fn (TicketComment $c) => TicketDiscussion::present($c))->values(),
            'timeline' => TicketTimeline::steps($ticket),
            'flow' => TicketFlow::stages($ticket),
            'dataUrl' => route($this->desk().'.tickets.data', $ticket),
            'commentsUrl' => route($this->desk().'.tickets.comments.store', $ticket),
            'decideUrl' => route($this->desk().'.tickets.decide', $ticket),
            'ticketsUrl' => route($this->desk().'.tickets'),
        ]);
    }

    /**
     * JSON re-fetch of this same ticket — lets the detail page pull a fresh
     * decision/status/timeline in place after approve/reject instead of a
     * full `window.location.reload()`.
     */
    public function data(Ticket $ticket): JsonResponse
    {
        $approver = $this->actor();
        abort_unless($this->owns($ticket, $approver), 403);

        $ticket->load(['requester', 'verificator', 'approver', 'assignedAgent', 'catalogSubject.itAgent', 'comments', 'attachments']);
        $lastDecision = TicketApproval::where('ticket_id', $ticket->id)->where('approver_id', $approver->id)->where('stage', $this->stage())->latest('created_at')->first();

        return response()->json([
            'ticket' => $this->presentTicket($ticket, $lastDecision),
            'comments' => $ticket->comments->map(fn (TicketComment $c) => TicketDiscussion::present($c))->values(),
            'timeline' => TicketTimeline::steps($ticket),
            'flow' => TicketFlow::stages($ticket),
        ]);
    }

    public function addComment(Request $request, Ticket $ticket): JsonResponse
    {
        $approver = $this->actor();
        abort_unless($this->owns($ticket, $approver), 403);
        abort_if(in_array($ticket->status, ['Closed', 'Rejected'], true), 422, 'Diskusi tiket ini sudah ditutup.');

        $data = $request->validate(TicketDiscussion::rules());

        $label = $this->stage() === ApprovalRouting::STAGE_VERIFICATION ? 'Verificator' : 'Approver';
        $comment = TicketDiscussion::store($ticket, $approver, $label, $label, $data, $request->file('file'));

        return response()->json(TicketDiscussion::present($comment), 201);
    }

    /**
     * Mencatat keputusan pada tahap yang sedang berjalan. Catatan wajib diisi
     * dan diperiksa di server, bukan hanya di antarmuka.
     *
     * Tahap verifikasi (Verificator):
     *   - Disetujui: tiket naik ke tahap persetujuan, statusnya tetap
     *     Waiting for Approval, dan Approver (manajer TI) diberi tahu.
     * Tahap persetujuan (Approver):
     *   - Disetujui: tiket dibuka (Open) dan diteruskan ke PIC Support IT.
     * Kedua tahap:
     *   - Minta Perbaikan: tiket kembali ke Requester sebagai Returned.
     *   - Ditolak: tiket berakhir sebagai Rejected.
     */
    public function decide(Request $request, Ticket $ticket): JsonResponse
    {
        $approver = $this->actor();
        abort_unless($this->owns($ticket, $approver), 403);
        abort_unless($ticket->status === 'Waiting for Approval', 422, 'Hanya tiket yang menunggu persetujuan yang bisa diputuskan.');
        abort_unless($ticket->approval_stage === $this->stage(), 422, 'Tiket ini tidak sedang berada pada tahap Anda.');

        $data = $request->validate([
            'decision' => 'required|in:approved,revision_requested,rejected',
            'note' => 'required|string|max:3000',
        ]);

        $isVerification = $this->stage() === ApprovalRouting::STAGE_VERIFICATION;
        $passesToApprover = $isVerification && $data['decision'] === 'approved';

        $forwardedTo = match (true) {
            $passesToApprover => 'Approver'.($ticket->approver ? ' - '.$ticket->approver->name : ''),
            $data['decision'] === 'approved' => $this->forwardedToLabel($ticket),
            default => 'Kirim ke Requester',
        };

        $ticket->update([
            'status' => match (true) {
                $passesToApprover => 'Waiting for Approval',
                $data['decision'] === 'approved' => 'Open',
                $data['decision'] === 'revision_requested' => 'Returned',
                default => 'Rejected',
            },
            'approval_stage' => $passesToApprover ? ApprovalRouting::STAGE_APPROVAL : null,
            // Returned tickets are editable like a Draft (see TicketController::update()),
            // but is_draft stays false — they were already submitted once, so
            // TicketTimeline must keep their submission/approval history instead
            // of collapsing to a bare "Draft saved" step.
            'is_draft' => false,
        ]);

        TicketApproval::create([
            'ticket_id' => $ticket->id,
            'approver_id' => $approver->id,
            'stage' => $this->stage(),
            'decision' => $data['decision'],
            'note' => $data['note'],
            'forwarded_to' => $forwardedTo,
        ]);

        $this->recordAudit($approver, $ticket, $data['decision'], $data['note'], $forwardedTo);
        $this->notifyRequester($ticket, $data['decision'], $data['note'], $passesToApprover);

        if ($passesToApprover && $ticket->approver) {
            NotificationService::notify(
                $ticket->approver,
                'approver',
                $ticket,
                'waiting_decision',
                'Menunggu Persetujuan Anda',
                "Tiket {$ticket->ticket_no} sudah diverifikasi {$approver->name} dan menunggu persetujuan Anda."
            );
        } elseif ($data['decision'] === 'approved') {
            NotificationService::notifyAssignedAgent(
                $ticket->fresh(),
                'ticket_created',
                'Tiket Baru Ditugaskan',
                "Tiket {$ticket->ticket_no} \"{$ticket->title}\" disetujui {$approver->name} dan diteruskan ke Anda."
            );
        }

        return response()->json(['status' => $ticket->fresh()->status, 'stage' => $ticket->fresh()->approval_stage]);
    }

    public function markNotificationRead(TicketNotification $notification): JsonResponse
    {
        $approver = $this->actor();
        abort_unless($notification->user_id === $approver->id, 403);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => Carbon::now()]);
        }

        return response()->json(['read' => true]);
    }

    public function markAllNotificationsRead(): JsonResponse
    {
        $approver = $this->actor();

        // Hanya peran ini. Tanpa penyaring role, "tandai semua terbaca" di satu
        // layar ikut membersihkan lonceng peran lain milik orang yang sama.
        TicketNotification::where('user_id', $approver->id)->where('role', $this->desk())->whereNull('read_at')->update(['read_at' => Carbon::now()]);

        return response()->json(['read' => true]);
    }

    private function notifyRequester(Ticket $ticket, string $decision, string $note, bool $passesToApprover = false): void
    {
        if (! $ticket->requester) {
            return;
        }

        [$type, $title, $message] = match (true) {
            $passesToApprover => ['ticket_approved', 'Tiket Lolos Verifikasi', "Tiket {$ticket->ticket_no} sudah diverifikasi dan kini menunggu persetujuan manajer TI."],
            $decision === 'approved' => ['ticket_approved', 'Tiket Disetujui', "Tiket {$ticket->ticket_no} disetujui dan diteruskan ke Tim Support IT."],
            $decision === 'revision_requested' => ['ticket_reopened', 'Perlu Diperbaiki', "Tiket {$ticket->ticket_no} dikembalikan untuk diperbaiki: {$note}"],
            default => ['ticket_rejected', 'Tiket Ditolak', "Tiket {$ticket->ticket_no} ditolak: {$note}"],
        };

        NotificationService::notify($ticket->requester, 'requester', $ticket, $type, $title, $message);
    }

    /**
     * Every approve/request-revision/reject decision lands in the same
     * Audit Trail the Admin console already reads (service_catalog,
     * sla_configuration, user_role_management) — "ticket_approval" is a
     * fourth module on that shared log, not a separate table.
     */
    private function recordAudit(User $approver, Ticket $ticket, string $decision, string $note, string $forwardedTo): void
    {
        $action = match ($decision) {
            'approved' => 'approve',
            'revision_requested' => 'request_revision',
            'rejected' => 'reject',
        };

        $tahap = $this->stage() === ApprovalRouting::STAGE_VERIFICATION ? 'Verificator' : 'Approver';

        $description = match ($decision) {
            'approved' => "{$approver->name} ({$tahap}) menyetujui tiket \"{$ticket->ticket_no}\" dan meneruskannya ke {$forwardedTo}.",
            'revision_requested' => "{$approver->name} ({$tahap}) meminta perbaikan pada tiket \"{$ticket->ticket_no}\": {$note}",
            'rejected' => "{$approver->name} ({$tahap}) menolak tiket \"{$ticket->ticket_no}\": {$note}",
        };

        AuditTrail::record($approver, [
            'module' => 'ticket_approval',
            'action' => $action,
            'target_type' => 'ticket',
            'target_id' => $ticket->id,
            'target_name' => $ticket->ticket_no,
            'old_value' => ['status' => 'Waiting for Approval'],
            'new_value' => ['status' => $ticket->status, 'tahap' => $tahap, 'catatan' => $note],
            'description' => $description,
        ]);
    }

    /**
     * Distribusi prioritas antrean dan tren keputusan untuk tiap rentang.
     *
     * @param  Collection<int,Ticket>  $pending
     * @return array<string,array<string,mixed>>
     */
    private function periodSummaries(User $approver, Collection $pending): array
    {
        $decisions = $this->decisionsQuery($approver)
            ->where('created_at', '>=', DashboardPeriod::cutoff('year'))
            ->get();

        return collect(DashboardPeriod::KEYS)
            ->mapWithKeys(function (string $period) use ($pending, $decisions) {
                $windowed = $pending->filter(
                    fn (Ticket $t) => $t->created_at->greaterThanOrEqualTo(DashboardPeriod::cutoff($period)),
                );

                $distribution = $this->priorityDistributionFor($windowed);
                $dominant = $distribution->sortByDesc('pct')->first();

                return [$period => [
                    'priorityDistribution' => $distribution->values()->all(),
                    'priorityTotal' => $windowed->count(),
                    'priorityHighlight' => $dominant && $dominant['count'] > 0
                        ? "{$dominant['priority']} mendominasi antrean periode ini ({$dominant['pct']}%) — prioritaskan tiket kategori ini saat meninjau inbox."
                        : 'Belum ada tiket menunggu pada periode ini.',
                    'decisionTrend' => $this->decisionTrendFor($decisions, $period),
                ]];
            })
            ->all();
    }

    /**
     * @param  Collection<int,Ticket>  $tickets
     * @return Collection<int,array{priority:string,count:int,pct:int}>
     */
    private function priorityDistributionFor(Collection $tickets): Collection
    {
        return collect(PriorityRegistry::all())->map(function (string $priority) use ($tickets) {
            $count = $tickets->where('priority', $priority)->count();

            return [
                'priority' => $priority,
                'count' => $count,
                'pct' => $tickets->count() > 0 ? (int) round($count / $tickets->count() * 100) : 0,
            ];
        });
    }

    /**
     * @param  Collection<int,TicketApproval>  $decisions
     * @return array<int,array{label:string,approved:int,rejected:int}>
     */
    private function decisionTrendFor(Collection $decisions, string $period): array
    {
        return DashboardPeriod::buckets($period)->map(function (array $bucket) use ($decisions) {
            $inBucket = $decisions->filter(
                fn (TicketApproval $d) => $d->created_at->between($bucket['start'], $bucket['end']),
            );

            return [
                'label' => $bucket['label'],
                'approved' => $inBucket->where('decision', 'approved')->count(),
                'rejected' => $inBucket->whereIn('decision', ['rejected', 'revision_requested'])->count(),
            ];
        })->values()->all();
    }

    private function decisionTrendByWeek(User $approver): array
    {
        $weeks = collect(range(5, 0))->map(fn (int $w) => Carbon::now()->startOfWeek()->subWeeks($w));

        $decisions = $this->decisionsQuery($approver)
            ->where('created_at', '>=', Carbon::now()->startOfWeek()->subWeeks(5))
            ->get();

        return $weeks->map(function (Carbon $weekStart, int $i) use ($decisions) {
            $weekEnd = $weekStart->clone()->endOfWeek();
            $inWeek = $decisions->filter(fn (TicketApproval $d) => $d->created_at->between($weekStart, $weekEnd));

            return [
                'label' => 'Minggu '.($i + 1),
                'approved' => $inWeek->where('decision', 'approved')->count(),
                'rejected' => $inWeek->whereIn('decision', ['rejected', 'revision_requested'])->count(),
            ];
        })->values()->all();
    }

    private function presentPendingRow(Ticket $t): array
    {
        return [
            'id' => $t->ticket_no,
            'layanan' => $t->service_name ?? '—',
            'subCategory' => $t->subcategory_name ?? '—',
            'subject' => $t->subject_name ?? $t->title,
            'category' => $t->issue_category ?? $t->category ?? '—',
            'priority' => $t->priority,
            'requester' => $t->requester?->name ?? '—',
            'created' => $t->created_at->translatedFormat('j M Y'),
            'createdAt' => $t->created_at->toIso8601String(),
            'href' => route($this->desk().'.tickets.show', $t),
        ];
    }

    private function presentTicket(Ticket $t, ?TicketApproval $lastDecision): array
    {
        return [
            'id' => $t->ticket_no,
            'title' => $t->title,
            'status' => $t->status,
            'priority' => $t->priority,
            'category' => $t->issue_category ?? $t->category ?? '—',
            'layananKatalog' => trim(($t->service_name ?? '—').($t->subject_name ? ' · '.$t->subject_name : '')),
            'description' => $t->description,
            'attachments' => $t->attachmentsPayload(),
            'createdAt' => $t->created_at->translatedFormat('j M Y · H:i'),
            'satisfactionRating' => $t->satisfaction_rating,
            'feedbackNote' => $t->feedback_note,
            'ratingSpeed' => $t->rating_speed,
            'ratingQuality' => $t->rating_quality,
            'ratingActive' => (bool) $t->rating_active,
            'sla' => $t->slaPayload(),
            'requester' => $t->requester ? [
                'name' => $t->requester->name,
                'unit' => $t->requester->unit,
                'email' => $t->requester->email,
            ] : null,
            // Same shape the Requester and Support detail screens use, so the
            // People panel reads identically wherever the ticket is opened.
            'people' => [
                'requester' => $t->requester ? ['name' => $t->requester->name, 'role' => 'Requester', 'email' => $t->requester->email] : null,
                'verificator' => $t->verificator ? ['name' => $t->verificator->name, 'role' => 'Verificator · '.$t->verificator->jabatan, 'email' => $t->verificator->email] : null,
                'approver' => $t->approver ? ['name' => $t->approver->name, 'role' => 'Approver · '.$t->approver->jabatan, 'email' => $t->approver->email] : null,
                'support' => TicketPeople::supportAgents($t),
            ],
            'stage' => $t->approval_stage,
            'canDecide' => $t->status === 'Waiting for Approval' && $t->approval_stage === $this->stage(),
            'lastDecision' => $lastDecision ? [
                'decision' => $lastDecision->decision,
                'decisionLabel' => self::DECISION_LABELS[$lastDecision->decision] ?? $lastDecision->decision,
                'note' => $lastDecision->note,
                'forwardedTo' => $lastDecision->forwarded_to,
                'at' => $lastDecision->created_at->translatedFormat('j M Y · H:i'),
            ] : null,
        ];
    }

    private function currentUserPayload(User $approver): array
    {
        return [
            'name' => $approver->name,
            'title' => trim(($approver->jabatan ?? ($this->desk() === 'verificator' ? 'Verificator' : 'Approver')).' · '.($approver->unit ?? '')),
            'initials' => $this->initials($approver->name),
        ];
    }

    private function initials(string $name): string
    {
        $parts = explode(' ', trim($name));

        return strtoupper(substr($parts[0] ?? '', 0, 1).substr($parts[1] ?? '', 0, 1));
    }

    private function notifications(User $approver): array
    {
        return NotificationService::present($approver, $this->desk(), 20, $this->desk().'.tickets.show', $this->desk().'.notifications.read');
    }

    private function formatWaitDuration(int $minutes): string
    {
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);

        return "{$days}h {$hours}j";
    }

    /** Tujuan tiket setelah disetujui Approver: PIC Support IT pada Subject katalog. */
    private function forwardedToLabel(Ticket $ticket): string
    {
        $agent = $ticket->catalogSubject?->itAgent;

        return $agent ? 'Support IT - '.($ticket->service_name ?? $agent->name) : 'Tim Support IT';
    }

    /** Tahap yang ditangani rute ini: `verification` atau `approval`. */
    private function stage(): string
    {
        return request()->route('stage') === ApprovalRouting::STAGE_VERIFICATION
            ? ApprovalRouting::STAGE_VERIFICATION
            : ApprovalRouting::STAGE_APPROVAL;
    }

    /** Kunci desk untuk rute, role, dan lonceng. */
    private function desk(): string
    {
        return $this->stage() === ApprovalRouting::STAGE_VERIFICATION ? 'verificator' : 'approver';
    }

    private function actor(): User
    {
        return $this->stage() === ApprovalRouting::STAGE_VERIFICATION
            ? CurrentActor::verificator()
            : CurrentActor::approver();
    }

    private function column(): string
    {
        return $this->stage() === ApprovalRouting::STAGE_VERIFICATION ? 'verificator_id' : 'approver_id';
    }

    /**
     * Apakah tiket ini milik pemutus yang sedang membuka. Approver baru melihat
     * tiket setelah tiket lolos verifikasi, atau kalau ia pernah memutuskannya.
     */
    private function owns(Ticket $ticket, User $user): bool
    {
        if ($ticket->{$this->column()} !== $user->id) {
            return false;
        }

        if ($this->stage() === ApprovalRouting::STAGE_VERIFICATION) {
            return true;
        }

        return $ticket->approval_stage === ApprovalRouting::STAGE_APPROVAL
            || TicketApproval::where('ticket_id', $ticket->id)->where('stage', ApprovalRouting::STAGE_APPROVAL)->exists();
    }

    /** Tiket yang sedang menunggu keputusan orang ini pada tahap ini. */
    private function pendingQuery(User $user)
    {
        return Ticket::where($this->column(), $user->id)
            ->where('status', 'Waiting for Approval')
            ->where('approval_stage', $this->stage());
    }

    /** Keputusan orang ini pada tahap ini. */
    private function decisionsQuery(User $user)
    {
        return TicketApproval::where('approver_id', $user->id)->where('stage', $this->stage());
    }
}
