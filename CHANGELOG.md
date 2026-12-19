# N2K Villa Portal — Changelog

## Pemeliharaan audit — 20 Desember 2026

- Laravel 13.48.0 dan dependency terbaru yang kompatibel dengan PHP 8.3.27.
- Penguncian transaksi reservasi/blokir, validasi tanggal, autentikasi akun nonaktif, throttle, serta perlindungan audit pengguna.
- API kalender menggunakan kueri rentang, katalog memiliki pagination dan alasan rekomendasi, sitemap serta metadata lokasi.
- Chatbot menggunakan jawaban terstruktur dengan penolakan di luar konteks dan ID villa dari data publik.
- Marker berbentuk pin dengan simbol villa, wisata, dan lokasi penting; perkiraan koordinat diberi label.
- Seeder idempoten dengan 23 unit aktif (17 unit simulasi tambahan) dan 15 destinasi; backup dan tes regresi tersedia.


## v1.2.0 — 2 Oktober 2026

- OpenAI chatbot diperbaiki menggunakan Laravel HTTP client dan OpenAI Responses API.
- OpenAI key sekarang dibaca melalui `config/services.php`, sehingga tetap bekerja saat Laravel config cache digunakan.
- Model OpenAI dapat diatur melalui `OPENAI_MODEL`; default source adalah `gpt-5.6-luna`.
- Chatbot tetap memiliki fallback pencarian database, tetapi mode OpenAI/fallback kini dibedakan pada UI.
- Riwayat chat dapat disimpan di `localStorage`, dapat dinonaktifkan, dan dapat dihapus dari panel chat.
- Riwayat percakapan terakhir dikirim sebagai konteks ke chatbot tanpa disimpan di database server.
- Tombol WhatsApp dan chatbot mengambang menggunakan ikon SVG yang sebenarnya.
- Peta seluruh unit menampilkan marker villa, destinasi wisata, dan lokasi penting lain dengan warna berbeda dan legenda.
- Peta detail villa juga menampilkan destinasi terdekat dengan warna berbeda.
- State aktif navbar publik dan sidebar dashboard ditambahkan.
- Proteksi owner aktif terakhir: tidak dapat dinonaktifkan atau diubah role jika belum ada owner aktif lain.
- Checkbox `Akun aktif` disembunyikan untuk owner aktif terakhir dan owner baru dibuat aktif secara otomatis.
- Tombol mata tampil/sembunyikan password ditambahkan pada login dan pengelolaan pengguna.
- `config/view.php` tidak lagi menggunakan `realpath()` sehingga tidak gagal pada laptop baru ketika folder compiled view belum ada.
- Folder runtime Laravel kosong dipertahankan melalui `.gitkeep`.
- Composer dipatok ke platform PHP `8.3.27` agar resolution dependency tetap kompatibel dengan PHP 8.3.x.
- `composer.lock` lama yang terkunci ke Symfony 8.1/PHP 8.4.1+ dihapus agar dibuat ulang pada instalasi pertama.
