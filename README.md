# Kedai Tuut POS

**Sistem kasir, pemesanan lewat QR meja, antrean dapur, dan dashboard usaha dalam satu aplikasi web.** Dibangun dengan PHP native berpola MVC, MySQL/MariaDB, JavaScript vanilla, dan CSS tanpa framework frontend.

> Screenshot berikut memakai database demo dan pesanan contoh. Tidak ada data transaksi pelanggan asli.

## Galeri aplikasi

| Dashboard admin | Kasir POS |
| --- | --- |
| [![Dashboard admin](docs/screenshots/02-dashboard-admin.png)](docs/screenshots/02-dashboard-admin.png) | [![Kasir POS](docs/screenshots/03-kasir-pos.png)](docs/screenshots/03-kasir-pos.png) |

| Antrean dapur | Menu pelanggan di ponsel |
| --- | --- |
| [![Antrean dapur](docs/screenshots/04-antrean-dapur.png)](docs/screenshots/04-antrean-dapur.png) | [<img src="docs/screenshots/05-menu-pelanggan.png" alt="Menu pelanggan di ponsel" width="300">](docs/screenshots/05-menu-pelanggan.png) |

<details>
<summary>Lihat layar login</summary>

![Layar login](docs/screenshots/01-login.png)

</details>

## Fitur

- **Kasir:** transaksi makan di tempat atau bawa pulang, pembayaran tunai dan QRIS statis, hitung kembalian, serta struk thermal 58 mm.
- **Pelanggan:** menu dari QR meja, keranjang, pemesanan tanpa akun, dan pemantauan status pesanan. Menu disiapkan sebagai PWA dengan service worker.
- **Dapur:** tiket pesanan aktif, pembaruan berkala, bunyi notifikasi, dan tombol untuk menandai pesanan siap disajikan.
- **Admin:** ringkasan operasional, pengelolaan menu, kategori, stok, meja dan QR, laporan penjualan, serta pengguna berdasarkan peran.

## Teknologi

PHP 8.2+, MySQL/MariaDB, Apache dengan `mod_rewrite`, HTML, CSS, JavaScript vanilla, dan [`chillerlan/php-qrcode`](https://github.com/chillerlan/php-qrcode) lewat Composer. Kode aplikasi berada di `app/`, front controller di `public/index.php`, dan skema serta seed database di `database/`.

## Menjalankan secara lokal

1. Aktifkan Apache dan MySQL/MariaDB. Pastikan ekstensi PHP `pdo_mysql`, `fileinfo`, dan `gd` tersedia.
2. Jalankan `composer install` di direktori proyek.
3. Salin `config/config.example.php` menjadi `config/config.php`, lalu isi koneksi database lokal. File `config.php` sengaja diabaikan Git.
4. Siapkan folder `storage/uploads`, `storage/qris`, dan `storage/logs` yang dapat ditulis web server. Bila ingin memakai QRIS statis, taruh gambar QRIS milik Anda di `storage/qris/qris-statis-tuut.png`.
5. Untuk **database baru yang boleh dikosongkan**, jalankan `php database/setup.php --force`. Perintah ini **menghapus dan membuat ulang** database sesuai `DB_NAME` di konfigurasi. Untuk database yang sudah berisi data, impor `database/schema.sql` dan `database/seed.sql` secara terpisah sesuai kebutuhan; jangan jalankan opsi `--force`.
6. Buka `http://localhost/kedai-tuut-pos/` jika proyek diletakkan di `htdocs/kedai-tuut-pos` pada XAMPP.

Akun awal dari `database/seed.sql` untuk demo lokal: `admin` / `admin12345`, `kasir` / `kasir12345`, dan `dapur` / `dapur12345`. Ganti kata sandi sebelum aplikasi dapat diakses orang lain.

## Alur singkat

```mermaid
flowchart LR
    A[Pelanggan scan QR meja] --> B[Menu dan keranjang]
    B --> C[Pesanan]
    D[Kasir POS] --> C
    C --> E[Antrean dapur]
    C --> F[Dashboard dan laporan]
    G[Admin] --> F
```

## Catatan keamanan

Jangan commit `config/config.php`, arsip backup, dump database, file unggahan, atau gambar QRIS asli. `.gitignore` sudah mengecualikannya. Gunakan kredensial database dan kata sandi akun yang berbeda untuk setiap lingkungan.
