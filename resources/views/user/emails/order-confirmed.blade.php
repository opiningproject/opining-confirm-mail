{{--
 | Shared shell for the order confirmation e-mail.
 |
 | Do not send this view directly - use one of the two variants:
 |   user.emails.order-confirmed-delivery   (bezorgen)
 |   user.emails.order-confirmed-pickup     (afhalen)
 |
 | Required data: ['order' => $order]. The restaurant (name, address, phone,
 | logo) is resolved inside; the palette is fixed monochrome.
 --}}
@php
    use App\Enums\OrderType;
    use App\Enums\PaymentType;
    use App\Enums\PaymentStatus;

    /* ------------------------------------------------------------------
     | Variant - delivery or pickup
     | ------------------------------------------------------------------ */
    $variant = $variant ?? ($order->order_type == OrderType::TakeAway ? 'pickup' : 'delivery');
    $isDelivery = $variant === 'delivery';

    /* ------------------------------------------------------------------
     | Restaurant - only the logo is per-restaurant; the palette is fixed
     | monochrome, so no theme colours are read here.
     | ------------------------------------------------------------------ */
    $restaurant = \App\Models\RestaurantDetail::first();

    $logo            = $restaurant->restaurant_logo ?? null;
    $hasLogo         = $logo && !str_contains($logo, 'blank-img.svg');
    $restaurantName  = $restaurant->restaurant_name ?? env('APP_NAME');
    $restaurantPhone = $restaurant->phone_no ?? null;
    $restaurantAddr  = $restaurant->rest_address ?? null;

    /* ------------------------------------------------------------------
     | Order data
     | ------------------------------------------------------------------ */
    $userDetail = $order->orderUserDetails;

    $customerAddress = ($isDelivery && $userDetail)
        ? implode(', ', array_filter([
            trim(($userDetail->street_name ?? '') . ' ' . ($userDetail->house_no ?? '')),
            $userDetail->addition ?? null,
            $userDetail->city ?? null,
            $userDetail->zipcode ?? null,
        ]))
        : null;

    /* ------------------------------------------------------------------
     | Requested time - "as soon as possible, 17:45" or "scheduled, 19:45 today"
     | ------------------------------------------------------------------ */
    $isAsap = ($order->delivery_time === 'ASAP');   // the accessor returns ASAP when no time was picked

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
        /* delivery_date is stored as Y/m/d; slashes make strtotime guess American order */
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
     | Payment - "iDEAL, already paid" or "Cash, still to be paid"
     | ------------------------------------------------------------------ */
    $paymentMethod = match ((string) $order->payment_type) {
        PaymentType::Card       => trans('email.order_confirmed.payment_card'),
        PaymentType::Cash       => trans('email.order_confirmed.payment_cash'),
        PaymentType::Ideal      => trans('email.order_confirmed.payment_ideal'),
        PaymentType::MarkAsPaid => trans('email.order_confirmed.payment_manual'),
        default                 => null,
    };

    $paymentState = ((string) $order->payment_status === PaymentStatus::Success)
        ? trans('email.order_confirmed.payment_paid')
        : trans('email.order_confirmed.payment_unpaid');

    $paymentLine = $paymentMethod ? $paymentMethod . ', ' . $paymentState : $paymentState;

    /* ------------------------------------------------------------------
     | When the order was placed - shown in the opening paragraph
     | ------------------------------------------------------------------ */
    $placedAt = \Carbon\Carbon::parse($order->created_at)
        ->locale(app()->getLocale() === 'dut' ? 'nl' : 'en');

    $subTotal = getOrderGrossAmount($order);

    /* ------------------------------------------------------------------
     | Monochrome palette - change these five values to restyle the mail
     | ------------------------------------------------------------------ */
    $font     = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    $ink      = '#1a1a1a';  // headings, amounts, accents
    $muted    = '#1a1a1a';  // was grey; all text is black now
    $line     = '#e6e6e6';  // hairlines
    $header   = '#ffffff';  // header block
    $onHeader = '#1a1a1a';  // text on the header block
    $soft     = '#f4f4f5';  // tinted blocks (order number chip)
    $panel    = '#1a1a1a';  // filled totals panel - set a brand colour here if wanted
    $onPanel  = '#ffffff';  // text inside that panel
    $panelLine= '#5a5a5a';  // divider above the total, inside the panel
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ trans('email.order_confirmed.your_order') }}</title>
    <!--[if mso]>
    <style>table,td,div,p,a{font-family:Arial,Helvetica,sans-serif !important;}</style>
    <![endif]-->
    <style>
        /* Narrow screens: the 600px layout would otherwise be zoomed out by the
           mail client, which shrinks every font size along with it. */
        @media only screen and (max-width: 620px) {
            .h-title  { font-size:19px !important; line-height:26px !important; }
            .h-lead   { font-size:14px !important; line-height:21px !important; }
        }
    </style>
</head>
<body style="margin:0 !important; padding:0 !important; width:100% !important; background:#f4f4f5; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

{{-- preheader (hidden inbox preview line) --}}
<div style="display:none; font-size:1px; color:#f4f4f5; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    {{ trans('email.order_confirmed.title', ['rest_name' => $restaurantName]) }}
    &nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f5; margin:0; padding:0;">
    <tr>
        <td align="center" style="padding:24px 12px;">

            {{-- Outlook has no max-width, so it gets a fixed-width ghost table --}}
            <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                   style="width:100%; max-width:600px; {{ $font }}">

                {{-- ============================ HEADER ============================ --}}
                <tr>
                    <td align="center"
                        style="background:{{ $header }}; border-radius:12px 12px 0 0; padding:28px 18px 24px 18px;">

                        @if($hasLogo)
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 20px auto;">
                                <tr>
                                    <td align="center" style="background:#ffffff; border-radius:10px; padding:12px 18px;">
                                        <img src="{{ $logo }}" alt="{{ $restaurantName }}" width="140"
                                             style="display:block; width:140px; max-width:140px; height:auto; border:0; outline:none; text-decoration:none;">
                                    </td>
                                </tr>
                            </table>
                        @else
                            <p style="margin:0 0 20px 0; {{ $font }} font-size:22px; line-height:28px; font-weight:600; color:{{ $onHeader }};">
                                {{ $restaurantName }}
                            </p>
                        @endif

                        <p class="h-title" style="margin:0 0 10px 0; {{ $font }} font-size:20px; line-height:28px; font-weight:600; color:{{ $onHeader }};">
                            {{ trans('email.order_confirmed.title', ['rest_name' => $restaurantName]) }}
                        </p>

                        <p class="h-lead" style="margin:0; {{ $font }} font-size:15px; line-height:23px; color:{{ $muted }};">
                            {{ $isDelivery
                                ? trans('email.order_confirmed.lead_delivery')
                                : trans('email.order_confirmed.lead_pickup', ['rest_name' => $restaurantName]) }}
                            {{ trans('email.order_confirmed.placed_at', [
                                'date' => $placedAt->translatedFormat('l j F'),
                                'time' => $placedAt->format('H:i'),
                            ]) }}
                        </p>

                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:20px auto 0 auto;">
                            <tr>
                                <td align="center"
                                    style="background:{{ $soft }}; border-radius:8px; padding:12px 22px; {{ $font }} font-size:15px; line-height:20px; color:{{ $ink }};">
                                    {{ trans('email.order_confirmed.order_number') }} {{ $order->order_number }}
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>

                {{-- ============ ADDRESS + ITEMS + NOTE, one block ============ --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 18px 0 18px;">
                        {{-- ---------------- 1. delivery / pick-up address ---------------- --}}
                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ $isDelivery
                                ? trans('email.order_confirmed.deliver_to')
                                : trans('email.order_confirmed.pickup_at') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ $isDelivery ? $customerAddress : $restaurantAddr }}
                        </p>
                        <p style="margin:4px 0 0 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ $timeLine }}
                        </p>

                        {{-- ---------------- 2. items ---------------- --}}
                        {{-- Every rule gets 18px of air on both sides: the table's top margin
                             above the first one, each row's padding around the rest. The last
                             row's bottom rule doubles as the divider before the note. --}}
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
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; color:{{ $muted }};">
                                                {!! $optionsHtml !!}
                                            </p>
                                        @endif
                                        @if($ingredientsHtml)
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; color:{{ $muted }};">
                                                {!! $ingredientsHtml !!}
                                            </p>
                                        @endif
                                        @if($dish->notes)
                                            <p style="margin:4px 0 0 16px; {{ $font }} font-size:16px; line-height:22px; font-style:italic; color:{{ $muted }};">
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

                        {{-- ---------------- 3. order note ---------------- --}}
                        @if($order->delivery_note)
                            {{-- no rule of its own: the last item row already carries one --}}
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

                    </td>
                </tr>

                {{-- ============ TOTALS, one filled block edge to edge ============ --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 0 0 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="background:{{ $panel }}; padding:18px;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.order_confirmed.subtotal') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                &euro; {{ number_format($subTotal, 2) }}
                                            </td>
                                        </tr>
                                        @if($order->platform_charge > 0)
                                            <tr>
                                                <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    {{ trans('email.order_confirmed.service_charge') }}
                                                </td>
                                                <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    &euro; {{ number_format($order->platform_charge, 2) }}
                                                </td>
                                            </tr>
                                        @endif
                                        @if($isDelivery)
                                            <tr>
                                                <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    {{ trans('email.order_confirmed.delivery') }}
                                                </td>
                                                <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    &euro; {{ number_format($order->delivery_charge, 2) }}
                                                </td>
                                            </tr>
                                        @endif
                                        @if($order->coupon_discount > 0)
                                            <tr>
                                                <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    {{ trans('email.order_confirmed.discount') }}
                                                </td>
                                                <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                    &ndash; &euro; {{ number_format($order->coupon_discount, 2) }}
                                                </td>
                                            </tr>
                                        @endif
                                        {{-- spacer: the rows above already carry 4px, so this makes 18px up to the line --}}
                                        <tr>
                                            <td colspan="2" style="height:14px; line-height:14px; font-size:0;">&nbsp;</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:18px 0 0 0; border-top:1px solid {{ $panelLine }}; {{ $font }} font-size:18px; line-height:24px; font-weight:600; color:{{ $onPanel }};">
                                                {{ trans('email.order_confirmed.total') }}
                                            </td>
                                            <td align="right" style="padding:18px 0 0 0; border-top:1px solid {{ $panelLine }}; {{ $font }} font-size:18px; line-height:24px; font-weight:600; color:{{ $onPanel }};">
                                                &euro; {{ number_format($order->total_amount, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" align="right" style="padding:4px 0 0 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $paymentLine }}
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>

                {{-- ============================ HELP ============================= --}}
                <tr>
                    <td style="background:#ffffff; border-radius:0 0 12px 12px; padding:4px 18px 28px 18px;">
                        {{-- ---------------- questions or comments ---------------- --}}
                        <p style="margin:28px 0 12px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.order_confirmed.questions') }}
                        </p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="{{ $font }} font-size:16px; line-height:22px; color:{{ $muted }};">
                                    @if($restaurantPhone)
                                        {{ trans('email.order_confirmed.help', ['rest_name' => $restaurantName]) }}
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $restaurantPhone) }}"
                                           style="color:{{ $ink }}; font-weight:600; text-decoration:underline;">{{ $restaurantPhone }}</a>.
                                    @else
                                        {{ trans('email.order_confirmed.help_no_phone', ['rest_name' => $restaurantName]) }}
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- =========================== FOOTER ============================ --}}
                <tr>
                    <td align="center" style="padding:22px 24px 8px 24px;">
                        <p style="margin:0 0 10px 0; {{ $font }} font-size:12px; line-height:18px; color:{{ $ink }};">
                            {{ trans('email.order_confirmed.security', ['rest_name' => $restaurantName]) }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:12px; line-height:18px; color:{{ $ink }};">
                            {{ $restaurantName }}@if($restaurantAddr) &nbsp;|&nbsp; {{ $restaurantAddr }}@endif
                        </p>
                        <p style="margin:8px 0 0 0; {{ $font }} font-size:12px; line-height:18px; color:{{ $ink }};">
                            {{ trans('email.common.all_rights_reserved', ['app_name' => env('APP_NAME')]) }}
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
