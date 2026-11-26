$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$url = 'http://127.0.0.1:8000/'

function Test-SoleServer {
    try {
        return (Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 2).StatusCode -eq 200
    } catch {
        return $false
    }
}

if (Test-SoleServer) {
    Write-Host "SOLE da chay tai $url"
    Start-Process $url
    exit 0
}

# Keep the server in THIS console. A detached child PowerShell can be killed
# when the short-lived launcher exits, leaving the browser without a server.
$browserJob = Start-Job -ScriptBlock {
    param($address)
    for ($attempt = 0; $attempt -lt 60; $attempt++) {
        try {
            if ((Invoke-WebRequest -Uri $address -UseBasicParsing -TimeoutSec 2).StatusCode -eq 200) {
                Start-Process $address
                return
            }
        } catch { }
        Start-Sleep -Seconds 1
    }
} -ArgumentList $url

try {
    Write-Host 'Dang khoi dong SOLE. Giu cua so nay mo trong luc su dung.'
    & (Join-Path $root 'start.ps1')
    if ($LASTEXITCODE -ne 0) { throw "May chu dung voi ma loi $LASTEXITCODE." }
} finally {
    Stop-Job $browserJob -ErrorAction SilentlyContinue
    Remove-Job $browserJob -Force -ErrorAction SilentlyContinue
}
