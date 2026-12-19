# N2K Villa Portal — Baseline v1.2.0

Baseline ini sudah memasukkan seluruh patch sebelumnya dan perbaikan terbaru berikut:

- Laravel 13 source baseline.
- Fix `BASE_PATH` Blade partial.
- Fix card action agar tidak terpotong.
- Fix Leaflet stacking agar peta tidak menimpa navbar.
- Navbar responsif, teks N2K/Villa & Interior tetap tampil, hamburger hanya pada mode nav tersembunyi.
- Hamburger paling kanan; theme toggle di sebelah kirinya; ikon matahari/bulan.
- Tombol login tidak tampil pada navbar publik.
- OpenAI chatbot benar-benar memanggil Responses API jika `OPENAI_API_KEY` tersedia.
- Riwayat chatbot opsional menggunakan localStorage.
- Floating WhatsApp/chat memakai SVG icon.
- Peta unit dan peta detail membedakan villa, destinasi wisata, dan lokasi penting lainnya dengan warna marker.
- Active state navbar publik dan sidebar dashboard.
- Proteksi owner aktif terakhir.
- Password show/hide eye icon pada login dan pengelolaan akun.
- Fix `config/view.php` agar tidak gagal pada folder compiled view yang belum ada.
- Runtime directory Laravel dipertahankan via `.gitkeep`.
- Composer platform ditargetkan PHP 8.3.27; lock lama yang tidak kompatibel dihapus.

Versi: **1.2.0**
Tanggal: **2 Oktober 2026**
