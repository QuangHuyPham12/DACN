$ErrorActionPreference = 'Stop'
$headers = @{ 'User-Agent' = 'SOLE student catalog image importer/1.0' }
$destination = Join-Path $PSScriptRoot '..\public\assets\catalog\photos'

$products = @(
    @{ slug = 'caven-court'; page = 'https://us.puma.com/us/en/pd/caven-2.0-mens-sneakers/392290' },
    @{ slug = 'smash-casual'; page = 'https://us.puma.com/us/en/pd/smash-30-translucent-mens-sneakers/405402' },
    @{ slug = 'rs-move-runner'; page = 'https://us.puma.com/us/en/pd/rs-x-hyper-prep-fall-unisex-sneakers/405734' },
    @{ slug = 'suede-classic'; page = 'https://us.puma.com/us/en/pd/suede-classic-xxi-sneakers/374915' }
)

foreach ($product in $products) {
    $html = (Invoke-WebRequest -Uri $product.page -Headers $headers -UseBasicParsing).Content
    $links = [regex]::Matches($html, 'https://images\.puma\.com[^"\\ ]+') |
        ForEach-Object { [System.Net.WebUtility]::HtmlDecode(($_.Value -replace '\\', '')) } |
        Where-Object { $_ -match 'w_2000,h_2000/.+/sv0[1-4]/' } |
        Select-Object -Unique
    if ($links.Count -lt 2) { throw "Khong lay duoc 2 goc anh cho $($product.slug)" }
    foreach ($index in 0..1) {
        $view = @('side', 'top')[$index]
        $output = Join-Path $destination "$($product.slug)-$view.png"
        Invoke-WebRequest -Uri $links[$index] -Headers $headers -UseBasicParsing -OutFile $output
        if ((Get-Item -LiteralPath $output).Length -lt 10000) { throw "Anh Puma qua nho: $output" }
        Write-Host "Downloaded $($product.slug) / $view"
    }
}
