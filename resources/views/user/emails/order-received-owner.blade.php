{{--
 | New order - the restaurant's copy.
 |
 | Goes to the restaurant the moment an order comes in. Operational, not
 | guest-facing: no logo, no welcome. The facts that decide what happens next
 | sit in the black block at the top - order number, delivery or pick-up, the
 | time, and whether the money still has to be collected.
 |
 | Required data: ['order' => $order], same model as the guest mails.
 |
 | Optional: $actionUrl - a link to the orders overview in the admin, not to
 | this single order: staff work the list, and a queued mail cannot be sure the
 | order is still the one that needs attention by the time it is opened.
 |
 | Pass the URL in from the caller rather than building it here. A mail may be
 | queued and rendered outside a tenant request, where route() can resolve to
 | the wrong host:
 |
 |   Mail::send('user.emails.order-received-owner', [
 |       'order'     => $order,
 |       'actionUrl' => route('orders'),
 |   ], ...)
 --}}
@php
    use App\Enums\OrderType;
    use App\Enums\PaymentType;
    use App\Enums\PaymentStatus;

    $restaurant     = \App\Models\RestaurantDetail::first();
    $restaurantName = $restaurant->restaurant_name ?? env('APP_NAME');

    $isDelivery = $order->order_type == OrderType::Delivery;
    $userDetail = $order->orderUserDetails;

    $carbonLocale = app()->getLocale() === 'dut' ? 'nl' : 'en';
    $placedAt = \Carbon\Carbon::parse($order->created_at)->locale($carbonLocale);

    $actionUrl = $actionUrl ?? null;

    /* ------------------------------------------------------------------
     | Customer
     | ------------------------------------------------------------------ */
    $customerName  = $userDetail->order_name ?? ($order->user->full_name ?? null);
    $customerPhone = $userDetail->order_contact_number ?? null;
    $customerEmail = $userDetail->order_email ?? null;

    $customerAddress = ($isDelivery && $userDetail)
        ? implode(', ', array_filter([
            trim(($userDetail->street_name ?? '') . ' ' . ($userDetail->house_no ?? '')),
            $userDetail->addition ?? null,
            $userDetail->city ?? null,
            $userDetail->zipcode ?? null,
        ]))
        : null;

    /* ------------------------------------------------------------------
     | Requested time - same rules as the guest mail
     | ------------------------------------------------------------------ */
    $isAsap = ($order->delivery_time === 'ASAP');

    if ($order->expected_delivery_time) {
        $expectedTime = date('H:i', strtotime($order->expected_delivery_time));
    } else {
        $window  = $isDelivery ? ($restaurant->delivery_time ?? '') : ($restaurant->take_away_time ?? '');
        $minutes = (int) \Illuminate\Support\Str::between((string) $window, '-', ' Min');
        $expectedTime = $minutes
            ? date('H:i', strtotime(\Carbon\Carbon::parse($order->created_at)->addMinutes($minutes)))
            : null;
    }

    if ($isAsap) {
        $timeLine = $expectedTime
            ? trans('email.order_confirmed.time_asap', ['time' => $expectedTime])
            : trans('email.order_confirmed.time_asap_plain');
    } else {
        $stamp = $order->delivery_date ? strtotime(str_replace('/', '-', $order->delivery_date)) : null;
        $day   = $stamp
            ? (date('Y-m-d', $stamp) === date('Y-m-d')
                ? trans('email.order_confirmed.today')
                : date('d-m-Y', $stamp))
            : '';
        $timeLine = trim(trans('email.order_confirmed.time_scheduled', [
            'time' => $order->delivery_time,
            'day'  => $day,
        ]));
    }

    /* ------------------------------------------------------------------
     | Payment - the restaurant needs to know whether to collect money
     | ------------------------------------------------------------------ */
    $paymentMethod = match ((string) $order->payment_type) {
        PaymentType::Card       => trans('email.order_confirmed.payment_card'),
        PaymentType::Cash       => trans('email.order_confirmed.payment_cash'),
        PaymentType::Ideal      => trans('email.order_confirmed.payment_ideal'),
        PaymentType::MarkAsPaid => trans('email.order_confirmed.payment_manual'),
        default                 => null,
    };

    $isPaid       = ((string) $order->payment_status === PaymentStatus::Success);
    $paymentState = $isPaid
        ? trans('email.order_confirmed.payment_paid')
        : trans('email.order_confirmed.payment_unpaid');
    $paymentLine  = $paymentMethod ? $paymentMethod . ', ' . $paymentState : $paymentState;

    $subTotal = getOrderGrossAmount($order);

    /* palette, same as the other mails */
    $font    = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    $ink     = '#1a1a1a';
    $line    = '#e6e6e6';
    $panel   = '#1a1a1a';
    $onPanel = '#ffffff';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ trans('email.order_owner.title') }}</title>
    <!--[if mso]>
    <style>table,td,div,p,a{font-family:Arial,Helvetica,sans-serif !important;}</style>
    <![endif]-->
    <style>
        @media only screen and (max-width: 620px) {
            .h-title { font-size:19px !important; line-height:26px !important; }
        }
    </style>
</head>
<body style="margin:0 !important; padding:0 !important; width:100% !important; background:#f4f4f5; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

{{-- preheader: the facts, so the inbox list is already triageable --}}
<div style="display:none; font-size:1px; color:#f4f4f5; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    {{ $order->order_number }} &middot;
    {{ $isDelivery ? trans('email.order_owner.type_delivery') : trans('email.order_owner.type_pickup') }} &middot;
    {{ $timeLine }} &middot; &euro; {{ number_format($order->total_amount, 2) }}
    &nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f5; margin:0; padding:0;">
    <tr>
        <td align="center" style="padding:24px 12px;">

            <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                   style="width:100%; max-width:600px; {{ $font }}">

                {{-- ===================== HEADER (no logo: internal) ===================== --}}
                <tr>
                    <td style="background:#ffffff; border-radius:12px 12px 0 0; padding:28px 18px 0 18px;">
                        <p class="h-title" style="margin:0 0 6px 0; {{ $font }} font-size:20px; line-height:28px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.order_owner.title') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ trans('email.order_owner.received_at', [
                                'date' => $placedAt->translatedFormat('l j F'),
                                'time' => $placedAt->format('H:i'),
                            ]) }}
                        </p>
                    </td>
                </tr>

                {{-- ============ WHAT DECIDES THE NEXT STEP, one block ============ --}}
                <tr>
                    <td style="background:#ffffff; padding:24px 0 0 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="background:{{ $panel }}; padding:18px;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.order_owner.order_number') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $order->order_number }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.order_owner.type') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $isDelivery
                                                    ? trans('email.order_owner.type_delivery')
                                                    : trans('email.order_owner.type_pickup') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.order_owner.time') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $timeLine }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.order_owner.payment') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $paymentLine }}
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- ========================= THE CUSTOMER ========================= --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 18px 0 18px;">

                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ $isDelivery
                                ? trans('email.order_owner.deliver_to')
                                : trans('email.order_owner.customer') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            @if($customerName){{ $customerName }}<br>@endif
                            @if($isDelivery && $customerAddress){{ $customerAddress }}<br>@endif
                            @if($customerPhone)
                                {{-- tappable: staff call the customer when something is unclear --}}
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $customerPhone) }}"
                                   style="color:{{ $ink }}; font-weight:600; text-decoration:underline;">{{ $customerPhone }}</a><br>
                            @endif
                            @if($customerEmail)
                                <a href="mailto:{{ $customerEmail }}"
                                   style="color:{{ $ink }}; text-decoration:underline;">{{ $customerEmail }}</a>
                            @endif
                        </p>

                        {{-- items --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                               style="margin:18px 0 0 0; border-top:1px solid {{ $line }};">
                            @foreach($order->dishDetails as $dish)
                                @php
                                    $dishData = $dish->dish ? $dish->dish : $dish->customItem;

                                    $optionsHtml = '';
                                    $dishIngredientsTotalAmount = 0;
                                    if (count($dish->orderDishOptionDetails) > 0) {
                                        $optionsHtml = str_replace('"', '', getDishOptionCategoryName(
                                            $dish->orderDishOptionDetails->pluck('dish_option_id')
                                        ) ?? '');
                                        $dishIngredientsTotalAmount = getDishOptionCategoryTotalAmount(
                                            $dish->orderDishOptionDetails->pluck('dish_option_id')
                                        );
                                    }

                                    $ingredientsHtml = str_replace('"', '', getOrderDishIngredients1($dish));
                                    $itemPrice = $dish->price * $dish->qty + $dish->paid_ingredient_total + $dishIngredientsTotalAmount;
                                @endphp
                                <tr>
                                    <td valign="top" style="padding:18px 12px 18px 0; border-bottom:1px solid {{ $line }};">
                                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                                            <span style="padding-right:4px;">{{ $dish->qty }}</span> {{ $dishData->name ?? '' }}
                                        </p>
                                        @if($optionsHtml)
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                                {!! $optionsHtml !!}
                                            </p>
                                        @endif
                                        @if($ingredientsHtml)
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                                {!! $ingredientsHtml !!}
                                            </p>
                                        @endif
                                        @if($dish->notes)
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; font-style:italic; color:{{ $ink }};">
                                                {{ $dish->notes }}
                                            </p>
                                        @endif
                                    </td>
                                    <td valign="top" align="right" width="90"
                                        style="padding:18px 0; border-bottom:1px solid {{ $line }}; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }}; white-space:nowrap;">
                                        &euro; {{ number_format($itemPrice, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>

                        {{-- order note --}}
                        @if($order->delivery_note)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="padding:18px 0 0 0;">
                                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                                            {{ trans('email.order_confirmed.order_note') }}
                                        </p>
                                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                            {{ $order->delivery_note }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        {{-- totals --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 0 0;">
                            <tr>
                                <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                    {{ trans('email.order_confirmed.subtotal') }}
                                </td>
                                <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                    &euro; {{ number_format($subTotal, 2) }}
                                </td>
                            </tr>
                            @if($order->platform_charge > 0)
                                <tr>
                                    <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        {{ trans('email.order_confirmed.service_charge') }}
                                    </td>
                                    <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        &euro; {{ number_format($order->platform_charge, 2) }}
                                    </td>
                                </tr>
                            @endif
                            @if($isDelivery)
                                <tr>
                                    <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        {{ trans('email.order_confirmed.delivery') }}
                                    </td>
                                    <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        &euro; {{ number_format($order->delivery_charge, 2) }}
                                    </td>
                                </tr>
                            @endif
                            @if($order->coupon_discount > 0)
                                <tr>
                                    <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        {{ trans('email.order_confirmed.discount') }}
                                    </td>
                                    <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                        &ndash; &euro; {{ number_format($order->coupon_discount, 2) }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="2" style="height:14px; line-height:14px; font-size:0;">&nbsp;</td>
                            </tr>
                            <tr>
                                <td style="padding:18px 0 0 0; border-top:1px solid {{ $line }}; {{ $font }} font-size:18px; line-height:24px; font-weight:600; color:{{ $ink }};">
                                    {{ trans('email.order_confirmed.total') }}
                                </td>
                                <td align="right" style="padding:18px 0 0 0; border-top:1px solid {{ $line }}; {{ $font }} font-size:18px; line-height:24px; font-weight:600; color:{{ $ink }};">
                                    &euro; {{ number_format($order->total_amount, 2) }}
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>

                {{-- =========================== ACTION ============================= --}}
                <tr>
                    <td style="background:#ffffff; border-radius:0 0 12px 12px; padding:24px 18px 28px 18px;">
                        @if($actionUrl)
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" style="background:{{ $ink }}; border-radius:8px;">
                                        <a href="{{ $actionUrl }}"
                                           style="display:inline-block; padding:14px 26px; {{ $font }} font-size:16px; line-height:20px; font-weight:600; color:#ffffff; text-decoration:none;">
                                            {{ trans('email.order_owner.open_orders') }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        @else
                            <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                {{ trans('email.order_owner.action_hint') }}
                            </p>
                        @endif
                    </td>
                </tr>

                {{-- =========================== FOOTER ============================ --}}
                <tr>
                    <td align="center" style="padding:22px 24px 8px 24px;">
                        <p style="margin:0; {{ $font }} font-size:12px; line-height:18px; color:{{ $ink }};">
                            {{ trans('email.reservation_owner.footer', ['rest_name' => $restaurantName]) }}
                        </p>
                    </td>
                </tr>

            </table>
            <!--[if mso]></td></tr></table><![endif]-->

        </td>
    </tr>
</table>
</body>
</html>
