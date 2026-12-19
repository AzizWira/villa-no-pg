# Catatan Rebuild Laravel 13

Versi ini menggantikan build Laravel 10 sebelumnya.

Perubahan utama:

1. Menggunakan `laravel/framework ^13.0` dan PHP `^8.3`.
2. Menggunakan struktur bootstrap Laravel modern melalui `Application::configure(...)`.
3. Middleware role didaftarkan di `bootstrap/app.php`.
4. Tidak menggunakan `app/Http/Kernel.php`, sehingga error namespace ganda `App\Http\App\Http\Middleware\...` tidak dapat muncul dari Kernel lama.
5. `composer.json` ditulis ulang sebagai JSON valid.
6. Routing web, autentikasi, CSRF, session, migration, seeder, dan role tetap memakai mekanisme Laravel.
7. Seluruh modul N2K dari versi Laravel sebelumnya dipertahankan: katalog, harga, kalender, reservasi internal, anti-bentrok, mitra approval, ulasan token, analitik, peta, WhatsApp, OTA portal, BinderByte, dan chatbot.
8. Ditambahkan `tools/check-requirements.php` dan `VERIFY_PROJECT.ps1` untuk mendeteksi masalah environment sebelum aplikasi dijalankan.
