# Bouwt uit de preview twee mail-klare HTML-bestanden (zonder previewbalk en JS).
$ErrorActionPreference = 'Stop'
$dir = $PSScriptRoot
$src = Join-Path $dir 'order-confirmed-preview.html'

$html = Get-Content -Raw -Encoding UTF8 $src

# --- previewbalk, script en <style> eruit; body-stijl inline (mailclients strippen <style>) ---
$html = [regex]::Replace($html, '(?s)<div class="bar">.*?</div>\r?\n', '')
$html = [regex]::Replace($html, '(?s)<script>.*?</script>\r?\n?', '')
# alleen de preview-CSS weg; de media queries in <style id="mail-css"> blijven staan
$html = [regex]::Replace($html, '(?s)<style id="preview-only">.*?</style>\r?\n?', '')
$html = $html.Replace('<body>',
  '<body style="margin:0; padding:0; width:100%; background:#f4f4f5; font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;">')

# Gmail blokkeert data:-afbeeldingen, dus het logo gaat als inline bijlage mee.
# send-test-mail.ps1 koppelt logo.png aan deze content-id.
$html = [regex]::Replace($html, 'src="data:image/png;base64,[^"]*"', 'src="cid:logo"')
# het reserve-logo voor de preview hoeft niet mee de mail in
$html = [regex]::Replace($html, '\s*data-default="[^"]*"', '')

# de naam-als-tekst variant is alleen nodig als er geen logo is
$html = [regex]::Replace($html, '(?s)\s*<p id="logoText".*?</p>', '')

# ---------------- variant: bezorgen (= de basisstaat van de preview) ----------------
$delivery = [regex]::Replace($html, '(?s)<title>.*?</title>',
                             '<title>Bestelling bevestigd - bezorgen</title>')

# ---------------- variant: afhalen ----------------
$pickup = [regex]::Replace($html, '(?s)<title>.*?</title>',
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

# --- wegschrijven zonder BOM ---
$utf8 = New-Object System.Text.UTF8Encoding($false)
$out1 = Join-Path $dir 'mail-bezorgen.html'
$out2 = Join-Path $dir 'mail-afhalen.html'
[System.IO.File]::WriteAllText($out1, $delivery, $utf8)
[System.IO.File]::WriteAllText($out2, $pickup, $utf8)

"geschreven: $out1  ($((Get-Item $out1).Length) bytes)"
"geschreven: $out2  ($((Get-Item $out2).Length) bytes)"

# --- sanity checks ---
"bezorgen: balk weg = $(-not $delivery.Contains('class=""bar""'))  script weg = $(-not $delivery.Contains('<script>'))  logo=cid = $($delivery.Contains('src=""cid:logo""'))  Bezorging-regel = $($delivery.Contains('rowDelivery'))  bestelnr = $($delivery.Contains('250227A07'))"
"afhalen : Hier afhalen = $($pickup.Contains('>Hier afhalen</p>'))  logo=cid = $($pickup.Contains('src=""cid:logo""'))  Bezorging-regel weg = $(-not $pickup.Contains('rowDelivery'))  totaal 15.63 = $($pickup.Contains('15.63'))  bestelnr = $($pickup.Contains('250227A07'))"
