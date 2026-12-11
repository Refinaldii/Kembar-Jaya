# Frontend — Kembar Jaya Farm

Folder `frontend/` berisi tampilan antarmuka pengguna (HTML, CSS, dan Vanilla JavaScript) yang terpisah dari folder `backend/` (Laravel + Filament). Frontend ini terhubung langsung ke REST API Laravel di `backend/routes/api.php`.

## Fitur Utama
- **Beranda (`#/home`)**: Hero, keunggulan, produk unggulan, serta berita/edukasi terbaru.
- **Katalog Produk (`#/products`)**: Pencarian produk, filter kategori, pengurutan harga/nama, pagination, dan tambah cepat ke keranjang.
- **Detail Produk (`#/products/:id`)**: Informasi stok, pemilih jumlah sesuai stok, tombol **+ Tambah ke Keranjang**, tombol **Beli Sekarang**, dan produk terkait.
- **Berita & Edukasi (`#/articles` & `#/articles/:slug`)**: Artikel unggulan, filter kategori, pencarian, pagination, dan halaman baca berita lengkap dengan artikel terkait.
- **Keranjang & Checkout / Buy (`#/cart` & `#/checkout`)**: Update jumlah (`+/-`), hapus item, form alamat penerima, pemilihan metode pembayaran (`Transfer Bank`, `E-Wallet`, `COD`), dan pembuatan pesanan (`POST /api/orders`).
  - *Catatan: Integrasi API ongkos kirim ditunda terlebih dahulu sesuai kebutuhan saat ini (`shipping_cost = 0`).*
- **Riwayat & Detail Pesanan (`#/orders` & `#/orders/:id`)**: Daftar pesanan pengguna, filter status, instruksi pembayaran, dan tombol konfirmasi pembayaran.
- **Autentikasi (`#/login`)**: Login & registrasi pelanggan (akun demo: `pelanggan@kembarjaya.com` / password: `password`).

## Cara Menjalankan

1. **Jalankan Backend Laravel** (membutuhkan PHP >= 8.3 sesuai `backend/composer.json`):
   ```bash
   cd backend
   php artisan serve --port=8000
   ```
2. **Jalankan Frontend**:
   - Buka `frontend/index.html` menggunakan server statis (misalnya ekstensi VS Code *Live Server*, atau `php -S localhost:5500 -t frontend`, atau langsung buka `index.html` di browser).
   - Secara default frontend memanggil API di `http://127.0.0.1:8000/api`.
   - Jika backend berjalan di URL/port lain, buka frontend dengan parameter `?api=http://localhost:8080/api` atau ubah melalui banner API yang muncul.
