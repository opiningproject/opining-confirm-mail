{{--
 | Table reservation - the restaurant's copy.
 |
 | Goes to the restaurant the moment a guest submits a request. This is an
 | operational mail, not a guest-facing one: no welcome, no logo, no marketing.
 | It exists so staff can triage from the inbox and act, so the facts sit high
 | and the guest's phone number is a tappable link.
 |
 | There is no reservations screen in the product yet, so the only way to
 | answer is to reach the guest directly. That is why calling them is the
 | button here, not a link into an app that does not exist.
 |
 | Worth doing when you wire this up: set Reply-To to the guest's address, so
 | hitting Reply in the mail client answers the guest instead of the system.
 |
 | Same data contract as user.emails.reservation-received:
 |
 |   $reservation = (object) [
 |       'starts_at'  => Carbon|string,
 |       'guests'     => int,
 |       'first_name' => string,
 |       'last_name'  => string,
 |       'email'      => string,
 |       'phone'      => string,
 |       'note'       => string|null,
 |       'created_at' => Carbon|string,
 |   ];
 --}}
@php
    $restaurant     = \App\Models\RestaurantDetail::first();
    $restaurantName = $restaurant->restaurant_name ?? env('APP_NAME');

    $carbonLocale = app()->getLocale() === 'dut' ? 'nl' : 'en';
    $startsAt = \Carbon\Carbon::parse($reservation->starts_at)->locale($carbonLocale);
    $sentAt   = \Carbon\Carbon::parse($reservation->created_at)->locale($carbonLocale);

    $guestName  = trim(($reservation->first_name ?? '') . ' ' . ($reservation->last_name ?? ''));
    $guestPhone = $reservation->phone ?? null;
    $guestEmail = $reservation->email ?? null;

    /* same palette as the guest mails */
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
    <title>{{ trans('email.reservation_owner.title') }}</title>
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

{{-- preheader: the facts, so the inbox preview is already triageable --}}
<div style="display:none; font-size:1px; color:#f4f4f5; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    {{ $startsAt->translatedFormat('l j F') }} {{ $startsAt->format('H:i') }} &middot;
    {{ trans('email.reservation_owner.guests_count', ['count' => $reservation->guests]) }} &middot; {{ $guestName }}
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
                            {{ trans('email.reservation_owner.title') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ trans('email.reservation_owner.received_at', [
                                'date' => $sentAt->translatedFormat('l j F'),
                                'time' => $sentAt->format('H:i'),
                            ]) }}
                        </p>
                    </td>
                </tr>

                {{-- ================== THE REQUEST, one filled block ================== --}}
                <tr>
                    <td style="background:#ffffff; padding:24px 0 0 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="background:{{ $panel }}; padding:18px;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_owner.date') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $startsAt->translatedFormat('l j F') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_owner.time') }}
                                            </td>
                                            <td align="right" style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ $startsAt->format('H:i') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; {{ $font }} font-size:16px; line-height:22px; color:{{ $onPanel }};">
                                                {{ trans('email.reservation_owner.guests') }}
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

                {{-- ========================== THE GUEST =========================== --}}
                <tr>
                    <td style="background:#ffffff; padding:28px 18px 0 18px;">

                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                            {{ trans('email.reservation_owner.guest') }}
                        </p>
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ $guestName }}<br>
                            @if($guestPhone)
                                {{-- tappable: calling the guest is the usual way this gets resolved --}}
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $guestPhone) }}"
                                   style="color:{{ $ink }}; font-weight:600; text-decoration:underline;">{{ $guestPhone }}</a><br>
                            @endif
                            @if($guestEmail)
                                <a href="mailto:{{ $guestEmail }}"
                                   style="color:{{ $ink }}; text-decoration:underline;">{{ $guestEmail }}</a>
                            @endif
                        </p>

                        @if(!empty($reservation->note))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                   style="margin:18px 0 0 0; border-top:1px solid {{ $line }};">
                                <tr>
                                    <td style="padding:18px 0 0 0;">
                                        <p style="margin:0 0 16px 0; {{ $font }} font-size:16px; line-height:22px; font-weight:600; color:{{ $ink }};">
                                            {{ trans('email.reservation_owner.note') }}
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

                {{-- =========================== ACTION ============================= --}}
                <tr>
                    <td style="background:#ffffff; border-radius:0 0 12px 12px; padding:24px 18px 28px 18px;">
                        @if($guestPhone)
                            {{-- the phone IS the action: staff read this on a phone and call back --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 14px 0;">
                                <tr>
                                    <td align="center" style="background:{{ $ink }}; border-radius:8px;">
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $guestPhone) }}"
                                           style="display:inline-block; padding:14px 26px; {{ $font }} font-size:16px; line-height:20px; font-weight:600; color:#ffffff; text-decoration:none;">
                                            {{ trans('email.reservation_owner.call_guest', ['phone' => $guestPhone]) }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        @endif
                        <p style="margin:0; {{ $font }} font-size:16px; line-height:22px; color:{{ $ink }};">
                            {{ $guestPhone
                                ? trans('email.reservation_owner.action_hint')
                                : trans('email.reservation_owner.action_hint_no_phone') }}
                        </p>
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
