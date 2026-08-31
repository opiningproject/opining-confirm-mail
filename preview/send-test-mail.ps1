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
    [ValidateSet('bezorgen', 'afhalen', 'beide')][string]$Variant = 'beide',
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
    Write-Host 'HTML opnieuw gebouwd uit order-confirmed-preview.html' -ForegroundColor DarkGray
}

$varianten = if ($Variant -eq 'beide') { @('bezorgen', 'afhalen') } else { @($Variant) }

foreach ($v in $varianten) {
    $file = Join-Path $dir "mail-$v.html"
    if (-not (Test-Path $file)) {
        throw "Niet gevonden: $file  -- draai eerst build-mail-html.ps1"
    }
}

$cred = Get-Credential -Message 'Gmail-adres + app-wachtwoord (niet je gewone wachtwoord)'
$from = $cred.UserName

$logoPath = Join-Path $dir 'logo.png'
$utf8 = [System.Text.Encoding]::UTF8

$smtp = New-Object System.Net.Mail.SmtpClient($SmtpServer, $Port)
$smtp.EnableSsl = $true
$smtp.Credentials = $cred.GetNetworkCredential()

try {
    foreach ($v in $varianten) {
        $file = Join-Path $dir "mail-$v.html"
        $html = Get-Content -Raw -Encoding UTF8 $file

        $subject = if ($v -eq 'bezorgen') {
            'Bestelling bevestigd - we bezorgen 250227A07'
        } else {
            'Bestelling bevestigd - klaar om af te halen 250227A07'
        }

        $msg = New-Object System.Net.Mail.MailMessage
        $msg.From = New-Object System.Net.Mail.MailAddress($from)
        $msg.To.Add($To)
        $msg.Subject = $subject
        $msg.SubjectEncoding = $utf8

        $view = [System.Net.Mail.AlternateView]::CreateAlternateViewFromString($html, $utf8, 'text/html')

        # Gmail toont geen data:-afbeeldingen; het logo gaat als inline bijlage
        # mee en wordt via cid:logo aangeroepen in de HTML.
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
