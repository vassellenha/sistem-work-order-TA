<?php

namespace App\Support;

use App\Models\AuditTrail;
use App\Models\Ticket;
use App\Models\TicketApproval;

/**
 * Perjalanan tiket sebagai tahapan:
 * Requester → Verificator → Approver → Support IT → Selesai.
 *
 * Tiket yang tidak memerlukan approval menampilkan satu tahap "Tanpa Approval"
 * sebagai pengganti tahap Verificator dan Approver.
 *
 * Pendamping TicketTimeline, bukan penggantinya: TicketTimeline mendaftar
 * setiap kejadian berurutan, sedangkan kelas ini menjawab "meja siapa yang
 * sedang memegang tiket" dalam sekali lihat. Keduanya diturunkan dari tiket
 * yang sama, sehingga tidak bisa saling bertentangan.
 *
 * Status adalah sumber kebenaran. Catatan keputusan (ticket_approvals) dan
 * audit hanya memperkaya tahap dengan siapa yang bertindak dan kapan.
 */
class TicketFlow
{
    /** Status saat Support IT sedang memegang tiket. */
    private const WITH_SUPPORT = ['Open', 'Assigned', 'In Progress', 'Waiting for Response'];

    /** @return array<string,mixed> */
    public static function stages(Ticket $ticket): array
    {
        $status = $ticket->status;
        $draft = $status === 'Draft';
        $waiting = $status === 'Waiting for Approval';
        $rejected = $status === 'Rejected';
        $returned = $status === 'Returned';
        $withSupport = in_array($status, self::WITH_SUPPORT, true);
        $resolved = $status === 'Resolved';
        $finished = in_array($status, Ticket::DONE_STATUSES, true);
        $closed = in_array($status, ['Completed', 'Closed'], true);

        $bySupport = $returned && self::returnedBySupport($ticket);

        // Support IT pernah memegang tiket berarti seluruh tahap approval lolos.
        $pastApproval = $withSupport || $finished || $bySupport;

        $f = compact('draft', 'waiting', 'rejected', 'returned', 'bySupport', 'pastApproval');

        $approvalStages = $ticket->verificator_id || $ticket->approver_id
            ? [
                self::decisionStage($ticket, ApprovalRouting::STAGE_VERIFICATION, $f),
                self::decisionStage($ticket, ApprovalRouting::STAGE_APPROVAL, $f),
            ]
            : [[
                'key' => 'approval',
                'name' => __('flow.stage.no_approval'),
                'sub' => $ticket->issue_category ?? __('flow.sub.direct'),
                'state' => $draft ? 'pending' : 'done',
                'by' => null,
                'at' => null,
            ]];

        $stages = [
            [
                'key' => 'requester',
                'name' => __('flow.stage.requester'),
                'sub' => __('flow.sub.submitted'),
                // Tiket Returned kembali ke meja requester, jadi tahap ini aktif lagi.
                'state' => $draft || $returned ? 'current' : 'done',
                'by' => $ticket->requester?->name,
                'at' => $draft ? null : $ticket->created_at?->locale('id')->translatedFormat('d M Y · H.i'),
            ],
            ...$approvalStages,
            [
                'key' => 'support_it',
                'name' => __('flow.stage.support_it'),
                'sub' => __('flow.sub.handling'),
                'state' => match (true) {
                    $withSupport => 'current',
                    $finished => 'done',
                    $bySupport => 'returned',
                    default => 'pending',
                },
                // PIC baru ditampilkan setelah Support IT benar-benar memegang tiket.
                'by' => $pastApproval ? ($ticket->assignedAgent?->name ?? __('flow.no_pic')) : null,
                'at' => $ticket->first_response_at?->locale('id')->translatedFormat('d M Y · H.i'),
            ],
            [
                'key' => 'done',
                'name' => __('flow.stage.done'),
                'sub' => $resolved ? __('flow.sub.awaiting_confirmation') : __('flow.sub.closed'),
                'state' => match (true) {
                    $closed => 'done',
                    $resolved => 'current',
                    default => 'pending',
                },
                'by' => null,
                'at' => match (true) {
                    $closed => $ticket->updated_at?->locale('id')->translatedFormat('d M Y · H.i'),
                    $resolved => $ticket->resolved_at?->locale('id')->translatedFormat('d M Y · H.i'),
                    default => null,
                },
            ],
        ];

        return [
            'stages' => $stages,
            'note' => match (true) {
                $closed => __('flow.note.closed'),
                $resolved => __('flow.note.resolved'),
                $withSupport => __('flow.note.with_support', [
                    'pic' => $ticket->assignedAgent?->name ?? __('flow.no_pic'),
                ]),
                $rejected => __('flow.note.rejected'),
                $bySupport => __('flow.note.returned_support'),
                $returned => __('flow.note.returned_approver'),
                $waiting && $ticket->approval_stage === ApprovalRouting::STAGE_VERIFICATION => __('flow.note.waiting_verification', [
                    'name' => $ticket->verificator?->name ?? __('flow.stage.verificator'),
                ]),
                $waiting => __('flow.note.waiting', ['name' => $ticket->approver?->name ?? __('flow.stage.approver')]),
                default => __('flow.note.draft'),
            },
            'noteState' => match (true) {
                $closed, $resolved => 'done',
                $rejected => 'rejected',
                $returned => 'returned',
                $withSupport, $waiting => 'current',
                default => 'pending',
            },
        ];
    }

    /**
     * Satu tahap keputusan: verifikasi (Verificator) atau persetujuan (Approver).
     *
     * @param  array<string,bool>  $f
     * @return array<string,mixed>
     */
    private static function decisionStage(Ticket $ticket, string $stage, array $f): array
    {
        $isVerification = $stage === ApprovalRouting::STAGE_VERIFICATION;
        $person = $isVerification ? $ticket->verificator : $ticket->approver;

        /** @var TicketApproval|null $decision keputusan terakhir pada tahap ini */
        $decision = $ticket->approvals->where('stage', $stage)->sortBy('created_at')->last();

        // Keputusan terakhir di antara kedua tahap: tahap mana yang menolak
        // atau meminta perbaikan saat tiket berstatus Rejected/Returned.
        $latest = $ticket->approvals->sortBy('created_at')->last();
        $endedHere = $latest !== null && $latest->stage === $stage;

        $currentStage = $ticket->approval_stage;

        $state = match (true) {
            $f['draft'] => 'pending',
            $f['waiting'] && $currentStage === $stage => 'current',
            $f['waiting'] && ! $isVerification => 'pending',
            $f['waiting'] => 'done',
            $f['rejected'] && $endedHere => 'rejected',
            $f['rejected'] => $isVerification ? 'done' : 'pending',
            $f['returned'] && ! $f['bySupport'] && $endedHere => 'returned',
            $f['returned'] && ! $f['bySupport'] => $isVerification ? 'done' : 'pending',
            $f['pastApproval'] => 'done',
            default => 'pending',
        };

        return [
            'key' => $isVerification ? 'verificator' : 'approver',
            'name' => __($isVerification ? 'flow.stage.verificator' : 'flow.stage.approver'),
            'sub' => __($isVerification ? 'flow.sub.verification' : 'flow.sub.approval'),
            'state' => $state,
            'by' => $person?->name,
            'at' => in_array($state, ['current', 'pending'], true) ? null : $decision?->created_at?->locale('id')->translatedFormat('d M Y · H.i'),
        ];
    }

    /**
     * Apakah status "Returned" saat ini berasal dari Support IT yang
     * mengembalikan tiket, bukan dari permintaan perbaikan pada tahap approval.
     * Kalau keduanya pernah terjadi, yang terakhir yang berlaku.
     */
    private static function returnedBySupport(Ticket $ticket): bool
    {
        $support = AuditTrail::where('target_type', 'ticket')
            ->where('target_id', $ticket->id)
            ->where('module', 'ticket_support')
            ->where('action', 'return')
            ->latest('created_at')
            ->first();

        if (! $support) {
            return false;
        }

        $approval = $ticket->approvals
            ->where('decision', 'revision_requested')
            ->sortBy('created_at')
            ->last();

        return ! $approval || $support->created_at->greaterThanOrEqualTo($approval->created_at);
    }
}
