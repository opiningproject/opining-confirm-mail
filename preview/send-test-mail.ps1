# Stuurt de mail-klare HTML naar je eigen inbox, zodat je het ontwerp in de
# echte Gmail-app op je telefoon kunt bekijken.
#
#   .\send-test-mail.ps1 -To serdarorman74@gmail.com
#   .\send-test-mail.ps1 -To serdarorman74@gmail.com -Variant afhalen
#
# Je wordt gevraagd om je Gmail-adres + een APP-WACHTWOORD (niet je gewone
# wachtwoord). Dat maak je aan in je Google-account; 2FA moet aan staan.

param(
    [Parameter(Mandatory = $true)][string]$To,
    [ValidateSet('bezorgen', 'afhalen', 'reservering', 'reservering-restaurant', 'bestelling-restaurant', 'alle', 'beide')][string]$Variant = 'alle',
    [switch]$SkipBuild,
    [string]$SmtpServer = 'smtp.gmail.com',
    [int]$Port = 587
)

$ErrorActionPreference = 'Stop'
$dir = $PSScriptRoot

# De mail-HTML wordt uit order-confirmed-preview.html gegenereerd. Altijd eerst
# bouwen, anders verstuur je de vorige versie. Met -SkipBuild sla je dit over
# (alleen zinvol als je de mail-*.html met de hand hebt aangepast).
if (-not $SkipBuild) {
    & (Join-Path $dir 'build-mail-html.ps1') | Out-Null
    Write-Host 'HTML opnieuw gebouwd uit de previews' -ForegroundColor DarkGray
}

$varianten = switch ($Variant) {
    'alle'  { @('bezorgen', 'afhalen', 'reservering', 'reservering-restaurant', 'bestelling-restaurant') }
    'beide' { @('bezorgen', 'afhalen') }   # de twee bestelvarianten
    default { @($Variant) }
}

foreach ($v in $varianten) {
    $file = Join-Path $dir "mail-$v.html"
    if (-not (Test-Path $file)) {
        throw "Niet gevonden: $file  -- draai eerst build-mail-html.ps1"
    }
}

# In de console vragen, niet via Get-Credential: dat opent op Windows een los
# venster dat achter de terminal kan verdwijnen.
Write-Host ''
Write-Host 'Gmail-adres + app-wachtwoord (16 tekens, niet je gewone wachtwoord)' -ForegroundColor Cyan
$user = Read-Host 'Gmail-adres'
$pass = Read-Host 'App-wachtwoord' -AsSecureString
$cred = New-Object System.Management.Automation.PSCredential($user, $pass)
$from = $cred.UserName

# per variant een eigen logo als dat bestaat (logo-reservering.png), anders logo.png
$utf8 = [System.Text.Encoding]::UTF8

$smtp = New-Object System.Net.Mail.SmtpClient($SmtpServer, $Port)
$smtp.EnableSsl = $true
$smtp.Credentials = $cred.GetNetworkCredential()

try {
    foreach ($v in $varianten) {
        $file = Join-Path $dir "mail-$v.html"
        $html = Get-Content -Raw -Encoding UTF8 $file

        $subject = switch ($v) {
            'bezorgen'    { 'Bestelling bevestigd - bezorgen 250227A07' }
            'afhalen'     { 'Bestelling bevestigd - afhalen 250227A07' }
            'reservering'            { 'Reserveringsaanvraag ontvangen - Biryani House' }
            'reservering-restaurant' { 'Nieuwe aanvraag: vrijdag 20 november 18:30, 8 personen' }
            'bestelling-restaurant'  { 'Nieuwe bestelling 250227A07 - Bezorgen 17:45, EUR 17.62' }
        }

        $msg = New-Object System.Net.Mail.MailMessage
        $msg.From = New-Object System.Net.Mail.MailAddress($from)
        $msg.To.Add($To)
        $msg.Subject = $subject
        $msg.SubjectEncoding = $utf8

        $view = [System.Net.Mail.AlternateView]::CreateAlternateViewFromString($html, $utf8, 'text/html')

        # Gmail toont geen data:-afbeeldingen; het logo gaat als inline bijlage
        # mee en wordt via cid:logo aangeroepen in de HTML.
        $logoPath = Join-Path $dir "logo-$v.png"
        if (-not (Test-Path $logoPath)) { $logoPath = Join-Path $dir 'logo.png' }

        if ((Test-Path $logoPath) -and $html.Contains('cid:logo')) {
            $logo = New-Object System.Net.Mail.LinkedResource($logoPath, 'image/png')
            $logo.ContentId = 'logo'
            $view.LinkedResources.Add($logo)
        }

        $msg.AlternateViews.Add($view)
        $smtp.Send($msg)
        $msg.Dispose()

        Write-Host "verstuurd [$v] -> $To" -ForegroundColor Green
    }
}
finally {
    $smtp.Dispose()
}
