$ErrorActionPreference = "Stop"

Write-Host "== N2K Villa Portal Laravel 13 - Verification ==" -ForegroundColor Cyan
php tools/check-requirements.php
composer validate --no-check-publish

if (-not (Test-Path "vendor/autoload.php")) {
    Write-Host "Folder vendor belum ada. Menjalankan composer install..." -ForegroundColor Yellow
    composer install
}

if (-not (Test-Path ".env")) {
    Copy-Item .env.example .env
    Write-Host ".env dibuat dari .env.example" -ForegroundColor Green
}

php artisan key:generate --force
php artisan optimize:clear
php artisan route:list

Write-Host "`nVerifikasi struktur Laravel berhasil." -ForegroundColor Green
Write-Host "Pastikan database n2k_villa sudah dibuat, lalu jalankan: php artisan migrate --seed" -ForegroundColor Yellow
