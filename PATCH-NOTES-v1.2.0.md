# N2K Villa Portal v1.2.0 — Patch Notes

Patch ini diterapkan di atas baseline `N2K_Villa_latest.zip`.

## Cara menerapkan
1. Backup project dan database jika sudah berisi data.
2. Extract isi patch ke root project N2K dan pilih **Replace**.
3. Jangan mengganti `.env` lokal dengan `.env.example`.
4. Hapus `composer.lock` lama karena lock baseline dibuat pada environment PHP 8.4.x.
5. Jalankan:

```powershell
Remove-Item composer.lock -Force -ErrorAction SilentlyContinue
Remove-Item vendor -Recurse -Force -ErrorAction SilentlyContinue
composer install
php artisan optimize:clear
```

Jika database sudah berisi data:

```powershell
php artisan migrate
```

Jika database lokal masih kosong dan ingin data demo:

```powershell
php artisan migrate:fresh --seed
```

Lalu:

```powershell
php artisan serve
```

## Perubahan utama
- OpenAI/chatbot diperbaiki dan diberi fallback jelas.
- Riwayat chat opsional di localStorage.
- Ikon WhatsApp dan chatbot menggunakan ikon SVG nyata.
- Marker peta membedakan vila, destinasi wisata, dan lokasi penting lain.
- Active state navbar/sidebar.
- Proteksi owner aktif terakhir.
- Toggle tampil/sembunyikan password.
- Fix direktori runtime Laravel dan `config/view.php` untuk pindah laptop.
