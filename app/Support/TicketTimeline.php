<?php

namespace App\Support;

use App\Models\Ticket;

/**
 * Linimasa status baca-saja yang diturunkan dari kolom tiket (status,
 * verificator_id, approver_id, approval_stage, resolved_at) dan catatan
 * keputusan di ticket_approvals.
 *
 *  - Tiket wajib approval: kirim -> verifikasi Verificator -> persetujuan
 *    Approver (manajer TI) -> Support IT.
 *  - Tiket tanpa approval: kirim -> langsung ke Support IT sebagai "Open".
 *
 * Tiket yang sudah berada di status lanjut (Resolved, Closed, Rejected, ...)
 * menampilkan langkah yang pasti sudah dilaluinya.
 */
class TicketTimeline
{
    public static function steps(Ticket $ticket): array
    {
        if ($ticket->status === 'Draft') {
            return [
                self::step('Draft saved', $ticket->requester?->name, $ticket->created_at, 'current'),
            ];
        }

        $steps = [
            self::step('Ticket submitted', $ticket->requester?->name, $ticket->created_at, 'done'),
        ];

        if ($ticket->verificator_id || $ticket->approver_id) {
            $verificatorName = $ticket->verificator?->name;
            $approverName = $ticket->approver?->name;
            $approvals = $ticket->approvals->sortBy('created_at');
            $verified = $approvals->first(fn ($d) => $d->stage === ApprovalRouting::STAGE_VERIFICATION && $d->decision === 'approved');
            $latest = $approvals->last();

            if ($ticket->status === 'Waiting for Approval') {
                if ($ticket->approval_stage === ApprovalRouting::STAGE_VERIFICATION) {
                    $steps[] = self::step('Waiting for verification', $verificatorName, null, 'current');
                    $steps[] = self::step('Waiting for IT manager approval', $approverName, null, 'pending');
                } else {
                    $steps[] = self::step('Verified', $verificatorName, $verified?->created_at, 'done');
                    $steps[] = self::step('Waiting for IT manager approval', $approverName, null, 'current');
                }
                $steps[] = self::step('Routed to Support IT', null, null, 'pending');

                return $steps;
            }

            if (in_array($ticket->status, ['Rejected', 'Returned'], true) && $latest !== null && $latest->decision !== 'approved') {
                $byVerificator = $latest->stage === ApprovalRouting::STAGE_VERIFICATION;

                if (! $byVerificator) {
                    $steps[] = self::step('Verified', $verificatorName, $verified?->created_at, 'done');
                }

                $who = $byVerificator ? $verificatorName : $approverName;

                $steps[] = $ticket->status === 'Rejected'
                    ? self::step($byVerificator ? 'Verification rejected' : 'Approval rejected', $who, $latest->created_at, 'rejected')
                    : self::step('Revision requested', $who, $latest->created_at, 'current');

                return $steps;
            }

            $approved = $approvals->first(fn ($d) => $d->stage === ApprovalRouting::STAGE_APPROVAL && $d->decision === 'approved');

            $steps[] = self::step('Verified', $verificatorName, $verified?->created_at, 'done');
            $steps[] = self::step('IT manager approval — Approved', $approverName, $approved?->created_at, 'done');
        }

        return array_merge($steps, self::supportSteps($ticket));
    }

    private static function supportSteps(Ticket $ticket): array
    {
        $pic = self::picLabel($ticket);
        $events = [];
        $arrivalPic = $pic;

        if ($ticket->status === 'Open') {
            $arrivalState = $events === [] ? 'current' : 'done';
            $steps = array_merge(
                [self::step('Routed to Support IT — Open', $arrivalPic, null, $arrivalState)],
                $events,
            );
            $steps[] = self::step('Resolved', null, null, 'pending');
            $steps[] = self::step('Closed', null, null, 'pending');

            return $steps;
        }

        if (in_array($ticket->status, ['Assigned', 'In Progress', 'Waiting for Response'], true)) {
            $steps = array_merge(
                [self::step('Routed to Support IT', $arrivalPic, null, 'done')],
                $events,
                [self::step("Support IT — {$ticket->status}", $pic, null, 'current')],
            );
            $steps[] = self::step('Resolved', null, null, 'pending');
            $steps[] = self::step('Closed', null, null, 'pending');

            return $steps;
        }

        // Resolved / Completed / Closed all passed through Support already.
        $steps = array_merge(
            [self::step('Support IT', $arrivalPic, null, 'done')],
            $events,
        );

        if ($ticket->status === 'Resolved') {
            $steps[] = self::step('Resolved — awaiting your confirmation', null, $ticket->resolved_at, 'current');
            $steps[] = self::step('Closed', null, null, 'pending');

            return $steps;
        }

        $steps[] = self::step('Resolved', null, $ticket->resolved_at, 'done');
        $steps[] = self::step('Closed', null, $ticket->updated_at, 'done');

        return $steps;
    }

    /** PIC saat ini, atau null kalau tiket belum punya PIC. */
    private static function picLabel(Ticket $ticket): ?string
    {
        return $ticket->assignedAgent?->name;
    }

    private static function step(string $label, ?string $who, $at, string $state): array
    {
        return [
            'label' => $label,
            'who' => $who,
            'at' => $at?->translatedFormat('j M Y · H:i'),
            'state' => $state,
        ];
    }
}
