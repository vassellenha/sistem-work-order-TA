<?php

/*
|--------------------------------------------------------------------------
| Ticket Flow — English
|--------------------------------------------------------------------------
|
| Used by App\Support\TicketFlow and rendered on every role's ticket detail.
|
*/

return [
    'title' => 'Status History',
    'no_pic' => 'no PIC yet',

    'stage' => [
        'requester' => 'Requester',
        'verificator' => 'Verificator',
        'approver' => 'Approver',
        'no_approval' => 'No Approval',
        'support_it' => 'Support IT',
        'done' => 'Done',
    ],

    'sub' => [
        'submitted' => 'Submission',
        'verification' => 'Verification',
        'approval' => 'Approval',
        'direct' => 'Straight to Support IT',
        'handling' => 'Handling',
        'awaiting_confirmation' => 'Awaiting requester confirmation',
        'closed' => 'Closed',
    ],

    'note' => [
        'draft' => 'Still a draft, not submitted by the requester yet.',
        'waiting_verification' => 'Awaiting verification by :name.',
        'waiting' => 'Awaiting approval by :name.',
        'returned_approver' => 'Sent back to the requester for revision.',
        'returned_support' => 'Sent back by Support IT for the requester to complete.',
        'rejected' => 'Rejected, never forwarded to Support IT.',
        'with_support' => 'Being handled by Support IT: :pic.',
        'resolved' => 'Resolved by Support IT, awaiting requester confirmation.',
        'closed' => 'Ticket finished and closed.',
    ],
];
