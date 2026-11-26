param(
    [string]$CatalogPath = (Join-Path $PSScriptRoot '..\database\data\shoe_catalog.json'),
    [string]$Destination = (Join-Path $PSScriptRoot '..\public\assets\catalog\photos')
)

$ErrorActionPreference = 'Stop'
$headers = @{
    'User-Agent' = 'SOLE student catalog image importer/1.0'
    'Accept-Language' = 'en-US,en;q=0.9'
}

# Demo names that are not official product names use the closest current line.
$searchNames = @{
    'air-force-everyday' = 'Nike Air Force 1'; 'court-vision-low' = 'Nike Court Vision'; 'air-max-motion' = 'Nike Air Max'; 'revolution-runner' = 'Nike Revolution shoe'
    'stan-smith-classic' = 'Adidas Stan Smith'; 'grand-court-base' = 'Adidas Grand Court'; 'runfalcon-daily' = 'Adidas Runfalcon'; 'lite-racer-adapt' = 'Adidas Lite Racer'
    '574-heritage' = 'New Balance 574'; '327-lifestyle' = 'New Balance 327'; 'fresh-foam-arishi' = 'New Balance Fresh Foam'; '480-court' = 'New Balance 480'
    'chuck-taylor-low' = 'Converse Chuck Taylor'; 'chuck-70-canvas' = 'Converse Chuck 70'; 'star-player-classic' = 'Converse Star Player'; 'run-star-motion' = 'Converse Run Star Motion'
    'old-skool-essential' = 'Vans Old Skool'; 'authentic-canvas' = 'Vans Authentic shoe'; 'slip-on-classic' = 'Vans Slip-On'; 'sk8-low-daily' = 'Vans Sk8-Low'
    'caven-court' = 'Puma Caven'; 'smash-casual' = 'Puma Smash'; 'rs-move-runner' = 'Puma RS-X'; 'suede-classic' = 'Puma Suede'
}

function Get-CommonsImages([string]$query) {
    $api = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrnamespace=6&gsrlimit=20&prop=imageinfo&iiprop=url|extmetadata&iiurlwidth=1200&format=json&origin=*&gsrsearch=' + [uri]::EscapeDataString($query)
    $payload = (Invoke-WebRequest -Uri $api -Headers $headers -UseBasicParsing).Content | ConvertFrom-Json
    if (-not $payload.query.pages) { return @() }
    return @($payload.query.pages.psobject.Properties.Value | Sort-Object index | Where-Object {
        $_.imageinfo -and $_.imageinfo[0].thumburl -and $_.title -notmatch '(?i)logo|icon|flag|map|shirt|sock|box'
    } | ForEach-Object {
        $info = $_.imageinfo[0]
        [pscustomobject]@{ title = $_.title; url = $info.thumburl; source_page = $info.descriptionurl; license = $info.extmetadata.LicenseShortName.value; attribution = $info.extmetadata.Artist.value }
    })
}

function Save-CommonsImage($image, [string]$baseName) {
    $temporary = Join-Path $Destination ('download-' + [guid]::NewGuid().ToString('N') + '.tmp')
    try {
        Invoke-WebRequest -Uri $image.url -Headers $headers -UseBasicParsing -TimeoutSec 60 -OutFile $temporary
        if ((Get-Item -LiteralPath $temporary).Length -lt 4096) { throw 'Image file is too small.' }
        $signature = [System.IO.File]::ReadAllBytes($temporary)[0..11]
        $extension = if ($signature[0] -eq 0x89 -and $signature[1] -eq 0x50 -and $signature[2] -eq 0x4E -and $signature[3] -eq 0x47) { 'png' }
            elseif ($signature[0] -eq 0xFF -and $signature[1] -eq 0xD8 -and $signature[2] -eq 0xFF) { 'jpg' }
            elseif ([System.Text.Encoding]::ASCII.GetString($signature[0..3]) -eq 'RIFF' -and [System.Text.Encoding]::ASCII.GetString($signature[8..11]) -eq 'WEBP') { 'webp' }
            else { throw 'Unsupported image format.' }
        $fileName = "$baseName.$extension"
        Move-Item -LiteralPath $temporary -Destination (Join-Path $Destination $fileName) -Force
        return $fileName
    } catch {
        Remove-Item -LiteralPath $temporary -Force -ErrorAction SilentlyContinue
        return $null
    }
}

New-Item -ItemType Directory -Force -Path $Destination | Out-Null
Get-ChildItem -LiteralPath $Destination -File | Remove-Item -Force
$catalog = Get-Content -Raw $CatalogPath | ConvertFrom-Json
$manifest = @()

foreach ($entry in $catalog) {
    $model = $searchNames[$entry.slug]
    $candidates = @(Get-CommonsImages "$model shoe")
    if ($candidates.Count -lt 2) { $candidates = @(Get-CommonsImages "$($entry.brand) sneakers") }
    if ($candidates.Count -lt 2) { throw "Khong tim duoc du anh Commons cho $($entry.name)" }
    $views = [ordered]@{}
    $saved = 0
    foreach ($image in $candidates) {
        $view = @('side', 'top')[$saved]
        $fileName = Save-CommonsImage $image "$($entry.slug)-$view"
        if (-not $fileName) { continue }
        $views[$view] = [pscustomobject]@{ file = $fileName; title = $image.title; source_page = $image.source_page; license = $image.license; attribution = $image.attribution }
        Write-Host "Downloaded $($entry.name) / $view -> $fileName"
        $saved++
        if ($saved -eq 2) { break }
    }
    if ($saved -lt 2) { throw "Khong tai duoc du anh cho $($entry.name)" }
    $manifest += [pscustomobject]@{ name = $entry.name; brand = $entry.brand; slug = $entry.slug; images = [pscustomobject]$views }
    Start-Sleep -Milliseconds 400
}

[System.IO.File]::WriteAllText(
    (Join-Path $Destination 'sources.json'),
    ($manifest | ConvertTo-Json -Depth 7),
    [System.Text.UTF8Encoding]::new($false),
)
