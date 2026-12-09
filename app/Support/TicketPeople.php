<?php

namespace App\Support;

use App\Models\SupportAgent;
use App\Models\Ticket;

/**
 * Daftar petugas Support IT yang terkait dengan sebuah tiket, untuk panel
 * "People" di layar detail tiket semua peran.
 *
 * Sumbernya PIC Support IT pada Subject katalog dan PIC yang sedang memegang
 * tiket. Keduanya sering orang yang sama, jadi daftar dirapatkan per nama.
 */
class TicketPeople
{
    /** @return list<array{name:string,role:string,email:?string}> */
    public static function supportAgents(Ticket $ticket): array
    {
        return collect([
            $ticket->catalogSubject?->itAgent,
            $ticket->assignedAgent,
        ])
            ->filter(fn ($agent) => $agent instanceof SupportAgent)
            ->unique('name')
            ->map(fn (SupportAgent $agent) => [
                'name' => $agent->name,
                'role' => 'Support IT',
                'email' => $agent->email,
            ])
            ->values()
            ->all();
    }
}
