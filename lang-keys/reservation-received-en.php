<?php

/*
 * Merge this block into resources/lang/en/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * Wording note: this mail confirms RECEIPT of a request, never the table
 * itself. Keep "request" and avoid "confirmed" in every string below.
 */

return [

    'reservation_received' => [
        'subject'        => 'Reservation request received - :rest_name',
        'title'          => 'We have received your request.',
        'lead'           => ':rest_name is reviewing your request and will let you know as soon as possible whether your table is free.',
        'sent_at'        => 'Your request was sent on :date at :time.',
        'status_pending' => 'Your table is not confirmed yet',
        'date'           => 'Date',
        'time'           => 'Time',
        'guests'         => 'Number of guests',
        'your_details'   => 'Your details',
        'note'           => 'Special request',
        'questions'      => 'Changing or cancelling',
        'help'           => 'Want to change something or withdraw the request? Contact :rest_name on',
        'help_no_phone'  => 'Want to change something or withdraw the request? Please contact :rest_name.',
    ],

];
