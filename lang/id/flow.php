<?php

/*
|--------------------------------------------------------------------------
| Alur Tiket — Bahasa Indonesia
|--------------------------------------------------------------------------
|
| Dipakai App\Support\TicketFlow dan dirender di detail tiket SEMUA role,
| jadi teksnya cukup ditulis sekali di sini. String sudah diterjemahkan di
| server, sehingga komponen React tidak perlu kamus tambahan.
|
*/

return [
    'title' => 'Riwayat Status',
    'no_pic' => 'belum ada PIC',

    'stage' => [
        'requester' => 'Requester',
        'verificator' => 'Verificator',
        'approver' => 'Approver',
        'no_approval' => 'Tanpa Approval',
        'support_it' => 'Support IT',
        'done' => 'Selesai',
    ],

    'sub' => [
        'submitted' => 'Pengajuan',
        'verification' => 'Verifikasi',
        'approval' => 'Persetujuan',
        'direct' => 'Langsung ke Support IT',
        'handling' => 'Penanganan',
        'awaiting_confirmation' => 'Menunggu konfirmasi requester',
        'closed' => 'Ditutup',
    ],

    'note' => [
        'draft' => 'Masih draft, belum dikirim requester.',
        'waiting_verification' => 'Menunggu verifikasi :name.',
        'waiting' => 'Menunggu persetujuan :name.',
        'returned_approver' => 'Dikembalikan ke requester untuk diperbaiki.',
        'returned_support' => 'Dikembalikan Support IT ke requester untuk dilengkapi.',
        'rejected' => 'Ditolak, tiket tidak diteruskan ke Support IT.',
        'with_support' => 'Sedang ditangani Support IT: :pic.',
        'resolved' => 'Sudah diselesaikan Support IT, menunggu konfirmasi requester.',
        'closed' => 'Tiket selesai dan ditutup.',
    ],
];
