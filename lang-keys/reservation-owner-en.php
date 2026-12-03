<?php

/*
 * Merge this block into resources/lang/en/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * This is the restaurant's copy of a reservation request: operational, short,
 * and written so staff can triage it from the inbox.
 */

return [

    'reservation_owner' => [
        /* the subject carries the facts, so the inbox list is already useful */
        'subject'        => 'New request: :date :time, :count guests',
        'title'          => 'New reservation request',
        'received_at'    => 'Received on :date at :time.',
        'date'           => 'Date',
        'time'           => 'Time',
        'guests'         => 'Number of guests',
        'guests_count'   => ':count guests',
        'guest'          => 'Guest',
        'note'           => 'Special request',
        'call_guest'     => 'Call :phone',
        'action_hint'    => 'The guest is waiting for an answer. Call or email to confirm or decline the table.',
        'action_hint_no_phone' => 'The guest is waiting for an answer. Email the guest to confirm or decline the table.',
        'footer'         => 'Automated message for :rest_name.',
    ],

];
