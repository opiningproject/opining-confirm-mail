<?php

/*
 * Merge this block into resources/lang/dut/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * Wording note: this mail confirms RECEIPT of a request, never the table
 * itself. Keep "aanvraag" and avoid "bevestigd" in every string below.
 */

return [

    'reservation_received' => [
        'subject'        => 'Reserveringsaanvraag ontvangen - :rest_name',
        'title'          => 'We hebben je aanvraag ontvangen.',
        'lead'           => ':rest_name bekijkt je aanvraag en laat zo snel mogelijk weten of je tafel vrij is.',
        'sent_at'        => 'Je aanvraag is verstuurd op :date om :time.',
        'status_pending' => 'Je tafel is nog niet bevestigd',
        'date'           => 'Datum',
        'time'           => 'Tijd',
        'guests'         => 'Aantal personen',
        'your_details'   => 'Jouw gegevens',
        'note'           => 'Speciaal verzoek',
        'questions'      => 'Wijzigen of annuleren',
        'help'           => 'Wil je iets aanpassen of de aanvraag intrekken? Neem contact op met :rest_name via',
        'help_no_phone'  => 'Wil je iets aanpassen of de aanvraag intrekken? Neem dan contact op met :rest_name.',
    ],

];
