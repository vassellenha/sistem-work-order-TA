<?php

namespace App\Support;

use App\Models\AuditTrail;
use App\Models\SupportAgent;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tiket "Lainnya" (requester memilih Layanan tapi tidak ada Subcategory yang
 * cocok) dilempar ke SEMUA PIC Support IT Layanan itu, bukan satu agent tetap,
 * beda dari tiket katalog biasa yang langsung dapat satu assigned_agent_id
 * lewat TicketController::resolveAssignedAgentId().
 *
 * Tiket broadcast tetap `assigned_agent_id = null` sampai salah satu PIC
 * benar-benar bertindak (membalas, mulai mengerjakan, dst; lihat
 * SupportController). Siapa pun yang pertama otomatis jadi pemiliknya, dan PIC
 * lain diberi tahu supaya tidak dua orang mengerjakan tiket yang sama.
 */
class TicketBroadcast
{
    /**
     * PIC yang berhak atas tiket ini: kosong kalau bukan tiket "Lainnya"
     * (catalog_subject_id terisi) atau Layanannya belum punya PIC Support IT
     * di Subject mana pun.
     *
     * @return Collection<int,SupportAgent>
     */
    public static function eligiblePics(Ticket $ticket): Collection
    {
        return self::itPics($ticket);
    }

    /** @return Collection<int,SupportAgent> */
    public static function itPics(Ticket $ticket): Collection
    {
        return self::picsFrom($ticket, fn ($service) => $service->activeItAgents());
    }

    /** @return Collection<int,SupportAgent> */
    private static function picsFrom(Ticket $ticket, callable $pool): Collection
    {
        if ($ticket->catalog_subject_id !== null || $ticket->service_catalog_service_id === null) {
            return collect();
        }

        $service = $ticket->catalogService;

        if (! $service) {
            return collect();
        }

        // unique('user_id'), bukan cuma get(): orang dengan lebih dari satu baris agent punya DUA baris SupportAgent
        // untuk akun yang sama — tanpa ini dia bisa muncul dua kali dan
        // dinotifikasi dua kali untuk tiket yang sama.
        return $pool($service)->get()->unique('user_id');
    }

    /**
     * Boleh melihat/bertindak atas tiket ini: sudah jadi miliknya, ATAU
     * tiketnya broadcast yang belum diklaim siapa pun dan dia salah satu
     * PIC yang berhak.
     */
    public static function canAct(Ticket $ticket, SupportAgent $agent): bool
    {
        if ($ticket->assigned_agent_id === $agent->id) {
            return true;
        }

        if ($ticket->assigned_agent_id !== null) {
            return false;
        }

        // user_id, bukan id baris SupportAgent — lihat catatan di
        // eligiblePics(): orang dobel peran punya dua baris, dan yang
        // dipakai claim/akses bisa jadi baris lain dari yang muncul di
        // daftar PIC (unique() cuma menyimpan salah satu).
        return self::eligiblePics($ticket)->contains('user_id', $agent->user_id);
    }

    /**
     * Kalau tiket ini broadcast dan belum diklaim, dan agent ini berhak —
     * jadikan miliknya, dan beri tahu PIC lain supaya tidak dua orang
     * mengerjakan tiket yang sama.
     *
     * Aman dipanggil untuk tiket yang bukan broadcast atau sudah diklaim —
     * tidak melakukan apa-apa, jadi bisa ditaruh di awal setiap aksi Support
     * tanpa perlu pengecekan tambahan di pemanggilnya.
     */
    public static function claimIfUnclaimed(Ticket $ticket, User $actorUser, SupportAgent $agent): void
    {
        if ($ticket->assigned_agent_id !== null) {
            return;
        }

        $pics = self::eligiblePics($ticket);

        if (! $pics->contains('user_id', $agent->user_id)) {
            return;
        }

        $ticket->update(['assigned_agent_id' => $agent->id]);

        AuditTrail::record($actorUser, [
            'module' => 'ticket_support',
            'action' => 'claim',
            'target_type' => 'ticket',
            'target_id' => $ticket->id,
            'target_name' => $ticket->ticket_no,
            'old_value' => ['assigned_agent' => null],
            'new_value' => ['assigned_agent' => $agent->name],
            'description' => "{$actorUser->name} mengklaim tiket \"{$ticket->ticket_no}\" (broadcast) dari ".count($pics).' PIC.',
        ]);

        $others = $pics->reject(fn (SupportAgent $pic) => $pic->user_id === $agent->user_id);

        $others->each(function (SupportAgent $pic) use ($ticket, $agent) {
            if (! $pic->user_id) {
                return;
            }

            NotificationService::notify(
                User::find($pic->user_id),
                NotificationService::roleForAgent($pic),
                $ticket,
                'ticket_claimed_by_other',
                'Tiket Sudah Ditangani',
                "Tiket {$ticket->ticket_no} \"{$ticket->title}\" sudah ditangani oleh {$agent->name}."
            );
        });
    }
}
