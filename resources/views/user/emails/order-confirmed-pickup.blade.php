{{--
 | Order confirmation - PICKUP variant (afhalen).
 |
 | Mail::send('user.emails.order-confirmed-pickup', ['order' => $order], ...)
 --}}
@include('user.emails.order-confirmed', ['order' => $order, 'variant' => 'pickup'])
