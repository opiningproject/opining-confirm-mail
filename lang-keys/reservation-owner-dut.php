<?php

/*
 * Merge this block into resources/lang/dut/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * This is the restaurant's copy of a reservation request: operational, short,
 * and written so staff can triage it from the inbox.
 */

return [

    'reservation_owner' => [
        /* the subject carries the facts, so the inbox list is already useful */
        'subject'        => 'Nieuwe aanvraag: :date :time, :count personen',
        'title'          => 'Nieuwe reserveringsaanvraag',
        'received_at'    => 'Binnengekomen op :date om :time.',
        'date'           => 'Datum',
        'time'           => 'Tijd',
        'guests'         => 'Aantal personen',
        'guests_count'   => ':count personen',
        'guest'          => 'Gast',
        'note'           => 'Speciaal verzoek',
        'call_guest'     => 'Bel :phone',
        'action_hint'    => 'De gast wacht op antwoord. Bel of mail om de tafel te bevestigen of af te wijzen.',
        'action_hint_no_phone' => 'De gast wacht op antwoord. Mail de gast om de tafel te bevestigen of af te wijzen.',
        'footer'         => 'Automatisch bericht voor :rest_name.',
    ],

];
