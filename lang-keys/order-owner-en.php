<?php

/*
 * Merge this block into resources/lang/en/email.php - do not copy the file
 * over the existing one, it holds many other keys.
 *
 * The restaurant's copy of a new order. The view also reuses keys from the
 * order_confirmed block (subtotal, service_charge, delivery, discount, total,
 * order_note, payment_* and time_*), so merge that block too.
 */

return [

    'order_owner' => [
        /* the subject carries the facts, so the inbox list is already useful */
        'subject'       => 'New order :order_no - :type :time, :total',
        'title'         => 'New order',
        'received_at'   => 'Received on :date at :time.',
        'order_number'  => 'Order number',
        'type'          => 'Type',
        'type_delivery' => 'Delivery',
        'type_pickup'   => 'Pick-up',
        'time'          => 'Time',
        'payment'       => 'Payment',
        'deliver_to'    => 'Delivery to',
        'customer'      => 'Customer',
        'open_orders'   => 'Open all orders',
        'action_hint'   => 'Handle the order in the orders screen.',
    ],

];
