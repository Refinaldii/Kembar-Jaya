$ErrorActionPreference = 'Stop'

$packageRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
$phpPackage = Get-ChildItem -LiteralPath $packageRoot -Directory -Filter 'PHP.PHP.8.4*' -ErrorAction SilentlyContinue | Select-Object -First 1
if (-not $phpPackage) {
    throw 'PHP 8.4 dari WinGet tidak ditemukan. Pastikan PHP.PHP.8.4 terpasang.'
}

$php = Join-Path $phpPackage.FullName 'php.exe'
if (-not (Test-Path -LiteralPath $php)) {
    throw "php.exe tidak ditemukan di $($phpPackage.FullName)."
}

$requiredExtensions = @('curl', 'fileinfo', 'intl', 'mbstring', 'openssl', 'PDO', 'pdo_sqlite', 'sqlite3', 'zip')
$loadedExtensions = & $php -m
$missingExtensions = $requiredExtensions | Where-Object { $_ -notin $loadedExtensions }
if ($missingExtensions) {
    throw "Ekstensi PHP belum aktif: $($missingExtensions -join ', '). Periksa php.ini."
}

Write-Output 'KJF_API_CHECKED'
try {
    $health = Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/health' -TimeoutSec 2
    if ($health.status -eq 'ok') {
        Write-Output 'KJF_API_READY'
        exit 0
    }
} catch {
}

$backendPath = $PSScriptRoot
$storageLink = Join-Path $backendPath 'public\storage'
Push-Location $backendPath
try {
    if (-not (Test-Path -LiteralPath $storageLink)) {
        & $php artisan storage:link
        if ($LASTEXITCODE -ne 0) {
            exit $LASTEXITCODE
        }
    }

    Write-Output 'Starting Kembar Jaya API on http://127.0.0.1:8000'
    & $php artisan serve --host=127.0.0.1 --port=8000
    exit $LASTEXITCODE
} finally {
    Pop-Location
}
