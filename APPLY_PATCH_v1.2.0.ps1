$ErrorActionPreference = "Stop"

Write-Host "N2K Villa Portal v1.2.0 - post patch" -ForegroundColor Cyan

if (!(Test-Path ".\artisan")) {
    throw "Jalankan script ini dari root project Laravel N2K (folder yang berisi artisan)."
}

Remove-Item ".\composer.lock" -Force -ErrorAction SilentlyContinue
Remove-Item ".\vendor" -Recurse -Force -ErrorAction SilentlyContinue

$runtimeDirs = @(
    ".\storage\framework\cache\data",
    ".\storage\framework\sessions",
    ".\storage\framework\views",
    ".\storage\logs",
    ".\bootstrap\cache"
)
foreach ($dir in $runtimeDirs) {
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
}

composer install
php artisan optimize:clear

Write-Host "Patch v1.2.0 selesai. Jika ada migration baru, jalankan php artisan migrate." -ForegroundColor Green
