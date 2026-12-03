{{--
 | Table reservation - RECEIPT OF REQUEST, not a confirmation.
 |
 | Sent the moment the guest submits the form. The table is not booked yet;
 | the restaurant still has to accept it. Every line here is written to say so,
 | so do not reuse this view for the later "your table is confirmed" mail.
 |
 | The app has no reservation model yet, so this view takes a plain object
 | rather than an Eloquent model:
 |
 |   $reservation = (object) [
 |       'starts_at'  => Carbon|string,   // date and time the guest asked for
 |       'guests'     => int,
 |       'first_name' => string,
 |       'last_name'  => string,
 |       'email'      => string,
 |       'phone'      => string,
 |       'note'       => string|null,     // "Speciaal verzoek", may be empty
 |       'created_at' => Carbon|string,   // when the request was submitted
 |   ];
 |
 |   Mail::send('user.emails.reservation-received', ['reservation' => $reservation], ...)
 --}}
@php
    /* ------------------------------------------------------------------
     | Restaurant - same source as the order mail
     | ------------------------------------------------------------------ */
    $restaurant = \App\Models\RestaurantDetail::first();

    $logo            = $restaurant->restaurant_logo ?? null;
    $hasLogo         = $logo && !str_contains($logo, 'blank-img.svg');
    $restaurantName  = $restaurant->restaurant_name ?? env('APP_NAME');
    $restaurantPhone = $restaurant->phone_no ?? null;
    $restaurantAddr  = $restaurant->rest_address ?? null;

    /* ------------------------------------------------------------------
     | Reservation
     | ------------------------------------------------------------------ */
    $carbonLocale = app()->getLocale() === 'dut' ? 'nl' : 'en';

    $startsAt = \Carbon\Carbon::parse($reservation->starts_at)->locale($carbonLocale);
    $sentAt   = \Carbon\Carbon::parse($reservation->created_at)->locale($carbonLocale);

    $guestName = trim(($reservation->first_name ?? '') . ' ' . ($reservation->last_name ?? ''));

    /* ------------------------------------------------------------------
     | Monochrome palette - same six values as the order mail
     | ------------------------------------------------------------------ */
    $font     = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    $ink      = '#1a1a1a';
    $line     = '#e6e6e6';
    $soft     = '#f4f4f5';  // the status chip
    $panel    = '#1a1a1a';  // the filled block holding date, time and party size
    $onPanel  = '#ffffff';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ trans('email.reservation_received.title') }}</title>
    <!--[if mso]>
    <style>table,td,div,p,a{font-family:Arial,Helvetica,sans-serif !important;}</style>
    <![endif]-->
    <style>
        @media only screen and (max-width: 620px) {
            .h-title  { font-size:19px !important; line-height:26px !important; }
            .h-lead   { font-size:14px !important; line-height:21px !important; }
        }
    </style>
</head>
<body style="margin:0 !important; padding:0 !important; width:100% !important; background:#f4f4f5; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

{{-- preheader (hidden inbox preview line) --}}
<div style="display:none; font-size:1px; color:#f4f4f5; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    {{ trans('email.reservation_received.lead', ['rest_name' => $restaurantName]) }}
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
                    <td align="center" style="background:#ffffff; border-radius:12px 12px 0 0; padding:28px 18px 24px 18px;">

                        @if($hasLogo)
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 20px auto;">
                                <tr>
                                    <td align="center" style="background:#ffffff; border-radius:10px; padding:12px 18px;">
                                        <img src="{{ $logo }}" alt="{{ $restaurantName }}" width="170"
                                             style="display:block; width:170px; max-width:170px; height:auto; border:0; outline:none; text-decoration:none;">
                                    </td>
                                </tr>
                            </table>
                        @else
                            <p style="margin:0 0 20px 0; {{ $font }} font-size:22px; line-height:28px; font-weight:600; color:{{ $ink }};">
                                {{ $restaurantName }}
                            </p>
                        @endif

                        <p class="h-title" style="margin:0 0 10px 0; {{ $font }} font-size:20px; line-height:28px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.reservation_received.title') }}
                        </p>

                        <p class="h-lead" style="margin:0; {{ $font }} font-size:15px; line-height:23px; color:{{ $ink }};">
                            {{ trans('email.reservation_received.lead', ['rest_name' => $restaurantName]) }}
                            {{ trans('email.reservation_received.sent_at', [
                                'date' => $sentAt->translatedFormat('l j F'),
                                'time' => $sentAt->format('H:i'),
                            ]) }}
                        </p>

                        {{-- the chip carries the status, so it cannot be mistaken for a booking --}}
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:20px auto 0 auto;">
                            <tr>
                                <td align="center"
                                    style="background:{{ $soft }}; border-radius:8px; padding:12px 22px; {{ $font }} font-size:15px; line-height:20px; color:{{ $ink }};">
                                    {{ trans('email.reservation_received.status_pending') }}
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>

                {{-- ================== THE REQUEST, one filled block ================== --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 0 0 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="background:{{ $panel }}; padding:18px;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_received.date') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $startsAt->translatedFormat('l j F') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_received.time') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $startsAt->format('H:i') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_received.guests') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $reservation->guests }}
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- ===================== GUEST DETAILS + NOTE ====================== --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 18px 0 18px;">

                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.reservation_received.your_details') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ $guestName }}<br>
                            {{ $reservation->email }}<br>
                            {{ $reservation->phone }}
                        </p>

                        @if(!empty($reservation->note))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                   style="margin:18px 0 0 0; border-top:1px solid {{ $line }};">
                                <tr>
                                    <td style="padding:18px 0 0 0;">
                                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                                            {{ trans('email.reservation_received.note') }}
                                        </p>
                                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                            {{ $reservation->note }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        @endif

                    </td>
                </tr>

                {{-- =================== CHANGING OR CANCELLING ====================== --}}
                <tr>
                    <td style="background:#ffffff; border-radius:0 0 12px 12px; padding:4px 18px 28px 18px;">
                        <p style="margin:28px 0 12px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.reservation_received.questions') }}
                        </p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="{{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                                    @if($restaurantPhone)
                                        {{ trans('email.reservation_received.help', ['rest_name' => $restaurantName]) }}
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $restaurantPhone) }}"
                                           style="color:{{ $ink }}; font-weight:600; text-decoration:underline;">{{ $restaurantPhone }}</a>.
                                    @else
                                        {{ trans('email.reservation_received.help_no_phone', ['rest_name' => $restaurantName]) }}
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
