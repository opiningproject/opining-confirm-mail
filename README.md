# opining-confirm-mail

Order confirmation e-mail for Opining, in two variants: **delivery** (bezorgen) and
**pickup** (afhalen). Table-based HTML with inline styles, built for real mail
clients rather than a browser.

## What's here

```
resources/views/user/emails/
  order-confirmed.blade.php            shared shell - all markup lives here
  order-confirmed-delivery.blade.php   thin wrapper, variant = delivery
  order-confirmed-pickup.blade.php     thin wrapper, variant = pickup

lang-keys/
  en.php   dut.php                     the order_confirmed block, to MERGE into
                                       resources/lang/<locale>/email.php

app/Console/Commands/
  SendTestOrderMail.php                php artisan mail:test-order <email>

preview/
  order-confirmed-preview.html         browser preview with a delivery/pickup switch
  build-mail-html.ps1                  strips the preview chrome -> mail-*.html
  send-test-mail.ps1                   mails those files to yourself over SMTP
  logo.png                             sample logo used by the preview
```

## Installing into the Laravel app

Copy `resources/views/user/emails/*` into the app at the same path. Then merge the
keys from `lang-keys/en.php` and `lang-keys/dut.php` into the existing
`resources/lang/<locale>/email.php` — those files hold many other keys, so merge,
never overwrite.

Send it like the existing order mail; the view needs nothing but `$order`:

```php
$variant = $order->order_type == OrderType::TakeAway ? 'pickup' : 'delivery';

Mail::send("user.emails.order-confirmed-{$variant}", ['order' => $order], function ($m) use ($order, $variant) {
    $m->to($order->orderUserDetails->order_email)
      ->subject(trans("email.order_confirmed.subject_{$variant}", ['order_no' => $order->order_number]));
});
```

## What the template reads

| Shown | Source |
| --- | --- |
| Logo, restaurant name, address, phone | `RestaurantDetail::first()` |
| Delivery address | `$order->orderUserDetails` |
| Requested time | `delivery_time` (`ASAP` = none picked), else `expected_delivery_time`, else `created_at` + the window from `delivery_time` / `take_away_time` |
| Payment line | `payment_type` (Card/Cash/Ideal/MarkAsPaid) + `payment_status` |
| Items, options, ingredients | `$order->dishDetails` via `getDishOptionCategoryName()` and `getOrderDishIngredients1()` |
| Amounts | `getOrderGrossAmount()`, `platform_charge`, `delivery_charge`, `coupon_discount`, `total_amount` |

The palette sits in one block at the top of the shell (`$ink`, `$line`,
`$panel`, …). It is monochrome by design; change those values to restyle the
whole mail.

## Testing the design

The preview is plain HTML, so it needs no PHP:

```powershell
cd preview
powershell -ExecutionPolicy Bypass -File .\send-test-mail.ps1 -To you@example.com
```

That rebuilds `mail-bezorgen.html` / `mail-afhalen.html` from the preview and
mails both to you. It asks for a Gmail address and an **app password** (SMTP
rejects a normal account password).

Two things the preview cannot tell you:

- The logo travels as an inline attachment (`cid:logo`) because Gmail blocks
  `data:` images. In production the Blade template uses the restaurant's own S3
  URL instead, which has to be publicly reachable or it arrives broken.
- Edit `preview/order-confirmed-preview.html`, never `mail-*.html` — those are
  generated and overwritten on every run.
