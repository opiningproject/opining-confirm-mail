# Bouwt uit de previews mail-klare HTML-bestanden (zonder previewbalk en JS).
$ErrorActionPreference = 'Stop'
$dir = $PSScriptRoot
$utf8 = New-Object System.Text.UTF8Encoding($false)

function Remove-PreviewChrome([string]$html) {
    # previewbalk, script en preview-CSS eruit; de media queries in
    # <style id="mail-css"> blijven staan
    $html = [regex]::Replace($html, '(?s)<div class="bar">.*?</div>\r?\n', '')
    $html = [regex]::Replace($html, '(?s)<script>.*?</script>\r?\n?', '')
    $html = [regex]::Replace($html, '(?s)<style id="preview-only">.*?</style>\r?\n?', '')

    # body-stijl inline, want mailclients strippen <style>
    $html = $html.Replace('<body>',
      '<body style="margin:0; padding:0; width:100%; background:#f4f4f5; font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;">')

    # Gmail blokkeert data:-afbeeldingen, dus het logo gaat als inline bijlage
    # mee. send-test-mail.ps1 koppelt logo.png aan deze content-id.
    $html = [regex]::Replace($html, 'src="data:image/png;base64,[^"]*"', 'src="cid:logo"')
    $html = [regex]::Replace($html, '\s*data-default="[^"]*"', '')

    # de naam-als-tekst variant is alleen nodig als er geen logo is
    $html = [regex]::Replace($html, '(?s)\s*<p id="logoText".*?</p>', '')

    return $html
}

function Write-Mail([string]$html, [string]$name) {
    $out = Join-Path $dir $name
    [System.IO.File]::WriteAllText($out, $html, $utf8)
    "geschreven: $out  ($((Get-Item $out).Length) bytes)"
}

# =================== bestelbevestiging: bezorgen / afhalen ===================
$order = Remove-PreviewChrome (Get-Content -Raw -Encoding UTF8 (Join-Path $dir 'order-confirmed-preview.html'))

$delivery = [regex]::Replace($order, '(?s)<title>.*?</title>',
                             '<title>Bestelling bevestigd - bezorgen</title>')

$pickup = [regex]::Replace($order, '(?s)<title>.*?</title>',
                           '<title>Bestelling bevestigd - afhalen</title>')
$pickup = $pickup.Replace(
  'Je bestelling wordt klaargemaakt en bezorgd op het adres hieronder.',
  'Je bestelling wordt klaargemaakt. Je kunt hem afhalen bij Le French Taco.')
$pickup = $pickup.Replace('>Bezorgen bij</p>', '>Hier afhalen</p>')
$pickup = $pickup.Replace(
  'Buitenstraat 17, Tilburg, 5041 CT',
  'Wagnerplein, Tilburg, 5011 LR')
# let op: geen niet-ASCII tekens in dit script - PS 5.1 leest .ps1 zonder BOM als ANSI
$pickup = [regex]::Replace($pickup, '(?s)\s*<tr id="rowDelivery">.*?</tr>', '')
$pickup = $pickup.Replace('&euro; 17.62</td>', '&euro; 15.63</td>')

Write-Mail $delivery 'mail-bezorgen.html'
Write-Mail $pickup   'mail-afhalen.html'

# ===================== reserveringsaanvraag: ontvangst =======================
$reservation = Remove-PreviewChrome (Get-Content -Raw -Encoding UTF8 (Join-Path $dir 'reservation-preview.html'))
Write-Mail $reservation 'mail-reservering.html'

# ============== reserveringsaanvraag: de kopie voor het restaurant ===========
$owner = Remove-PreviewChrome (Get-Content -Raw -Encoding UTF8 (Join-Path $dir 'reservation-owner-preview.html'))
Write-Mail $owner 'mail-reservering-restaurant.html'

# ================ nieuwe bestelling: de kopie voor het restaurant ============
$orderOwner = Remove-PreviewChrome (Get-Content -Raw -Encoding UTF8 (Join-Path $dir 'order-owner-preview.html'))
Write-Mail $orderOwner 'mail-bestelling-restaurant.html'

# --- sanity checks ---
"bezorgen   : balk weg = $(-not $delivery.Contains('class=""bar""'))  logo=cid = $($delivery.Contains('src=""cid:logo""'))  Bezorging-regel = $($delivery.Contains('rowDelivery'))  bestelnr = $($delivery.Contains('250227A07'))"
"afhalen    : Hier afhalen = $($pickup.Contains('>Hier afhalen</p>'))  Bezorging-regel weg = $(-not $pickup.Contains('rowDelivery'))  totaal 15.63 = $($pickup.Contains('15.63'))"
"reservering: balk weg = $(-not $reservation.Contains('class=""bar""'))  logo=cid = $($reservation.Contains('src=""cid:logo""'))  status = $($reservation.Contains('nog niet bevestigd'))  datum = $($reservation.Contains('vrijdag 20 november'))"
"restaurant : balk weg = $(-not $owner.Contains('class=""bar""'))  geen logo = $(-not $owner.Contains('cid:logo'))  belknop = $($owner.Contains('Bel 06'))  geen dashboard = $(-not $owner.Contains('dashboard'))"
"bestelling : balk weg = $(-not $orderOwner.Contains('class=""bar""'))  geen logo = $(-not $orderOwner.Contains('cid:logo'))  betaling = $($orderOwner.Contains('nog te betalen'))  knop = $($orderOwner.Contains('Open alle bestellingen'))"
