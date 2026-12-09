<?php

/*
 * Merge this block into resources/lang/dut/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * The restaurant's copy of a new order. The view also reuses keys from the
 * order_confirmed block (subtotal, service_charge, delivery, discount, total,
 * order_note, payment_* and time_*), so merge that block too.
 */

return [

    'order_owner' => [
        /* the subject carries the facts, so the inbox list is already useful */
        'subject'       => 'Nieuwe bestelling :order_no - :type :time, :total',
        'title'         => 'Nieuwe bestelling',
        'received_at'   => 'Binnengekomen op :date om :time.',
        'order_number'  => 'Bestelnummer',
        'type'          => 'Soort',
        'type_delivery' => 'Bezorgen',
        'type_pickup'   => 'Afhalen',
        'time'          => 'Tijd',
        'payment'       => 'Betaling',
        'deliver_to'    => 'Bezorgen bij',
        'customer'      => 'Klant',
        'open_orders'   => 'Open alle bestellingen',
        'action_hint'   => 'Verwerk de bestelling in het bestellingenoverzicht.',
    ],

];
