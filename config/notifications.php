<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email mirror of the in-app bell
    |--------------------------------------------------------------------------
    |
    | Every notification NotificationService raises is a candidate for email;
    | only the types listed below actually reach an inbox. An allowlist rather
    | than a blocklist on purpose — a notification type added later stays silent
    | until someone decides it is worth an interruption, which is the safe way
    | round when the cost of being wrong is a few hundred unwanted emails.
    |
    | The kill switch exists for the first deploy. Turn email off, let the app
    | settle, then turn it on: SLA alerts in particular are backfilled lazily
    | when a user opens a page (NotificationService::syncSlaAlerts), so flipping
    | this on over an existing ticket backlog is what a burst would look like.
    |
    */

    'email' => [

        'enabled' => env('NOTIFY_EMAIL_ENABLED', true),

        /*
         | Chosen so that every email either (a) confirms something the
         | recipient just did, or (b) asks them to act. Deliberately left out:
         |
         | - discussion_message — by far the highest-volume type; a busy ticket
         |   would email every participant on each reply, with no threading or
         |   digest to absorb it. The bell already covers it.
         | - sla_warning / sla_breach — see the note above about lazy backfill.
         |   Proposal TA menetapkan notifikasi SLA hanya tampil di portal.
         | - ticket_closed / decision_recorded / history_updated — informational
         |   endings; nothing is asked of the recipient.
         |
         | Adding one back is a single line here.
         */
        'types' => [
            'ticket_created',       // requester's own submission, and a PIC being handed a ticket
            'waiting_decision',     // verificator/approver: action required
            'ticket_approved',
            'ticket_rejected',
            'ticket_resolved',
            'ticket_reopened',      // returned for revision: action required
        ],
    ],
];
