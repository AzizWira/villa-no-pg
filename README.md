# N2K Villa Portal — v1.2.0

N2K Villa Portal adalah website profil, pencarian, perbandingan, peta, harga/ketersediaan, dan portal direct inquiry untuk seluruh unit N2K di Kota Batu. Transaksi tidak dilakukan di website; customer dapat melanjutkan ke admin WhatsApp atau platform eksternal yang tersedia pada masing-masing unit.

## Stack

- Laravel `^13.8`
- PHP `^8.3`
- Target kompatibilitas Composer: PHP `8.3.27`
- MySQL / MariaDB
- Blade + CSS/JavaScript native
- Leaflet + OpenStreetMap
- OpenAI Responses API
- BinderByte API untuk wilayah administratif Indonesia

## Fitur utama v1.2.0

### Customer

- Katalog dan detail seluruh unit N2K.
- Filter tanggal, jumlah tamu, kamar, budget, fasilitas, kategori, rating, area, connection villa, dan destinasi.
- Kalender harga/ketersediaan per malam.
- Harga weekday/weekend dan harga khusus per tanggal/rentang.
- Favorit, Bandingkan, dan Rencana Menginap tanpa login.
- WhatsApp per unit berdasarkan admin penanggung jawab.
- WhatsApp mengambang untuk seluruh admin aktif.
- Link Agoda/Traveloka/Tiket.com/platform eksternal per unit.
- Peta unit dengan marker berbeda untuk villa, destinasi wisata, dan lokasi penting lain.
- Navigasi lokasi ke Google Maps berdasarkan koordinat.
- Chatbot AI N2K berbasis database publik.
- Riwayat chatbot opsional di localStorage perangkat customer.
- Ulasan dengan token satu kali.
- Light/dark mode dan responsive.

### Owner/Admin

- Kelola unit, media, harga, kalender, reservasi internal, blokir/perawatan, destinasi, ulasan, pengajuan mitra, dan analitik.
- Audit log.
- Owner dapat mengelola owner/admin/mitra.
- Owner aktif terakhir dilindungi agar sistem tidak kehilangan akses owner.

### Mitra

- Mengajukan unit baru.
- Mengajukan perubahan atau penghapusan unit.
- Semua perubahan perlu approval admin/owner.
- Tidak dapat mengelola reservasi, kalender, atau harga.
- Dapat melihat performa unit miliknya.

## Instalasi Windows

Project tidak harus diletakkan di `htdocs` jika dijalankan menggunakan `php artisan serve`.

```powershell
cd D:\gawean\N2K_Villa
php -v
composer -V
composer install
```

Proyek memakai composer.lock yang telah diperbarui dan diuji untuk PHP 8.3.27. Composer menggunakan pengaturan platform:

```json
"platform": {
  "php": "8.3.27"
}
```

Gunakan composer install agar versi dependency mengikuti lock yang telah diuji.

Buat environment:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Buat database `n2k_villa`, lalu isi konfigurasi database pada `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=n2k_villa
DB_USERNAME=root
DB_PASSWORD=
```

Untuk database kosong:

```powershell
php artisan migrate --seed
php artisan optimize:clear
php artisan serve
```

Buka:

```text
http://127.0.0.1:8000
```

## OpenAI chatbot

Isi `.env`:

```env
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4.1-mini
```

Setelah mengubah `.env`:

```powershell
php artisan optimize:clear
```

Jika API key tidak tersedia atau request OpenAI gagal, chatbot akan jatuh ke pencarian database dan UI menampilkan `Mode pencarian database`, sehingga kondisi AI tidak lagi tersamarkan.

Riwayat chatbot hanya disimpan di browser melalui localStorage jika customer mengaktifkan opsi `Simpan riwayat di perangkat ini`. Riwayat tidak dibuat sebagai tabel database.

## BinderByte

Isi jika digunakan:

```env
BINDERBYTE_API_KEY=
```

BinderByte digunakan untuk provinsi, kabupaten/kota, kecamatan, dan kelurahan. Latitude/longitude tetap dipilih manual melalui peta.

## Akun demo

| Role | Email | Password |
|---|---|---|
| Owner | `owner@n2k.test` | `N2KOwner123!` |
| Admin | `rina@n2k.test` | `N2KAdmin123!` |
| Admin | `budi@n2k.test` | `N2KAdmin123!` |
| Mitra | `mitra@n2k.test` | `N2KMitra123!` |

## Verifikasi

```powershell
php tools\check-requirements.php
php artisan route:list
php artisan migrate:status
```

Lihat `CHANGELOG.md` untuk perubahan versi.

## Backup dan pengujian

- Jalankan `php artisan db:seed` untuk menambah data awal secara idempoten. Listing tambahan berstatus draft sampai koordinat, kapasitas, admin, dan harga dikonfirmasi. Di form unit tersedia konfirmasi koordinat bangunan; peta publik memberi keterangan jika titik masih berupa perkiraan.
- Jalankan `php artisan test` untuk regresi. Pengujian integrasi memerlukan database MySQL dengan seeder; perubahan reservasi dan akun di-rollback.
- Jalankan `php artisan n2k:backup` untuk backup database dan folder uploads. Arsip disimpan di storage/app/backups.
- Backup dijadwalkan pukul 02.00 melalui Laravel Scheduler. Pada laptop Windows ini terdapat task lokal "N2K Villa Portal - Daily Backup" di Task Scheduler yang memakai akun pengguna saat login. Pada server lain, jalankan `php artisan schedule:work` sebagai proses terkelola atau jadwalkan `php artisan schedule:run` setiap menit. Pilih satu mekanisme jadwal per server.
- Untuk pemulihan, ekstrak arsip, impor database.sql ke database tujuan yang sesuai, dan salin uploads ke public/uploads.
- Simpan APP_DEBUG=false pada lingkungan publik, gunakan HTTPS, dan ganti kredensial demo sebelum digunakan operasional.
