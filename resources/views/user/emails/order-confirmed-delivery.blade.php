{{--
 | Order confirmation - DELIVERY variant (bezorgen).
 |
 | Mail::send('user.emails.order-confirmed-delivery', ['order' => $order], ...)
 --}}
@include('user.emails.order-confirmed', ['order' => $order, 'variant' => 'delivery'])
