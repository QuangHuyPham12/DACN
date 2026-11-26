$ErrorActionPreference = 'Stop'
$storeStatePath = Join-Path $PSScriptRoot 'storage\logs\scheduler-worker.json'
if (-not (Test-Path -LiteralPath $storeStatePath)) { Write-Host 'Không có tác vụ nền SOLE được ghi nhận.'; return }
$storeState = Get-Content -LiteralPath $storeStatePath -Raw | ConvertFrom-Json
$storePhp = Join-Path $PSScriptRoot '..\.tools\php\php.exe'
if (-not (Test-Path -LiteralPath $storePhp)) { $storePhp = (Get-Command php -ErrorAction Stop).Source }
$storePhp = (Resolve-Path -LiteralPath $storePhp).Path
$storeProcess = Get-Process -Id ([int]$storeState.processId) -ErrorAction SilentlyContinue
if ($storeState.root -ne $PSScriptRoot) { throw 'Thông tin tác vụ không thuộc dự án này.' }
if ($storeProcess) {
    if ($storeProcess.Path -ne $storePhp -or $storeProcess.StartTime.ToUniversalTime().Ticks -ne [long]$storeState.startTicks) {
        throw 'PID đã được dùng lại hoặc không đúng PHP của dự án. Không dừng tiến trình.'
    }
    Stop-Process -Id $storeProcess.Id
}
Remove-Item -LiteralPath $storeStatePath
$storePidPath = Join-Path $PSScriptRoot 'storage\logs\scheduler.pid'
if (Test-Path -LiteralPath $storePidPath) { Remove-Item -LiteralPath $storePidPath }
Write-Host 'Đã dừng scheduler SOLE. Chạy start-worker.ps1 để bật lại sau khi đổi cấu hình.'
