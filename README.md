# Kedai Tuut POS

**POS, pemesanan QR per meja, layar dapur, dan back office untuk operasional kedai.**

> Dari pelanggan memindai QR, memilih varian menu, dan mengirim pesanan; kasir mengelola pembayaran, dapur menyiapkan pesanan, lalu pemilik memantau stok dan penjualan. Satu alur, empat tampilan sesuai peran.

**PHP 8.2+ · MySQL/MariaDB · Vanilla JavaScript · CSS murni · PWA**

[![Kedai Tuut POS: tampilan kasir dan pemesanan QR meja](docs/portfolio/dribbble-01-cover.png)](docs/portfolio/README.md)

<sub>Visual portofolio memakai screenshot aplikasi dan ilustrasi foto menu. Seluruh screenshot memakai data demo sintetis.</sub>

[Galeri Dribbble dan LinkedIn](docs/portfolio/README.md) · [Screenshot dashboard admin](docs/screenshots/02-dashboard-admin.png)

## Yang bisa dilihat di proyek ini

| Area | Kemampuan utama | Layar |
| --- | --- | --- |
| **Pelanggan** | QR meja bertoken, pencarian menu, varian dengan harga tambahan, keranjang, checkout tanpa akun, status pesanan | [Menu](docs/screenshots/05-menu-pelanggan.png) · [Varian](docs/screenshots/14-opsi-pelanggan.png) · [Status](docs/screenshots/16-status-pesanan.png) |
| **Kasir** | Pesanan dine in/takeaway, draft tersimpan otomatis, pembayaran tunai/QRIS, hitung kembalian, antrean dan riwayat | [POS](docs/screenshots/03-kasir-pos.png) · [Pembayaran](docs/screenshots/06-pembayaran-kasir.png) · [Antrean](docs/screenshots/07-pesanan-kasir.png) |
| **Dapur** | Tiket aktif, detail varian dan catatan, pembaruan otomatis, tanda siap disajikan | [Kitchen display](docs/screenshots/04-antrean-dapur.png) |
| **Admin** | Dashboard, menu dan opsi, stok, QR meja, laporan, pengguna, identitas bisnis | [Laporan](docs/screenshots/13-laporan.png) · [Stok](docs/screenshots/12-stok.png) · [QR meja](docs/screenshots/11-qr-meja.png) |

## Alur produk

~~~mermaid
flowchart LR
    QR["QR unik per meja"] --> Menu["Menu pelanggan"]
    Menu --> Varian["Varian + keranjang"]
    Varian --> Pesanan["Pesanan"]
    POS["Kasir POS"] --> Pesanan
    Pesanan --> Antrean["Antrean kasir"]
    Pesanan --> Dapur["Tiket dapur"]
    Pesanan --> Data[("MySQL")]
    Data --> Admin["Dashboard, stok, laporan"]
~~~

### 1. Pelanggan memesan langsung dari meja

QR meja membuka menu sesuai meja tanpa membuat akun. Pelanggan bisa mencari menu, memilih varian wajib atau opsional, melihat tambahan harga sebelum memasukkan item ke keranjang, menulis catatan, lalu memilih bayar tunai di kasir atau QRIS statis. Keranjang disimpan per meja di browser. Setelah checkout, halaman status menampilkan nomor, total, pembayaran, dan perubahan status lewat polling.

| Menu dari QR | Pilih varian dan harga |
| :---: | :---: |
| [<img src="docs/screenshots/05-menu-pelanggan.png" alt="Menu pelanggan dari QR meja" width="280">](docs/screenshots/05-menu-pelanggan.png) | [<img src="docs/screenshots/14-opsi-pelanggan.png" alt="Pilihan varian dan harga tambahan" width="280">](docs/screenshots/14-opsi-pelanggan.png) |

| Keranjang dan pembayaran | Status pesanan |
| :---: | :---: |
| [<img src="docs/screenshots/15-keranjang-pelanggan.png" alt="Keranjang pelanggan" width="280">](docs/screenshots/15-keranjang-pelanggan.png) | [<img src="docs/screenshots/16-status-pesanan.png" alt="Status pesanan pelanggan" width="280">](docs/screenshots/16-status-pesanan.png) |

### 2. Kasir menyelesaikan transaksi

POS menyediakan pencarian menu, filter kategori, pilihan meja atau takeaway, varian dan catatan per item, serta draft yang tersimpan otomatis selama sesi. Kasir dapat menyimpan pesanan untuk dibayar kemudian atau langsung menyelesaikan pembayaran. Untuk tunai tersedia nominal cepat, keypad, dan hitung kembalian; QRIS memakai alur konfirmasi pembayaran. Struk disiapkan untuk printer thermal 58 mm.

[![POS dengan pesanan aktif](docs/screenshots/03-kasir-pos.png)](docs/screenshots/03-kasir-pos.png)

[![Modal pembayaran tunai dan kembalian](docs/screenshots/06-pembayaran-kasir.png)](docs/screenshots/06-pembayaran-kasir.png)

### 3. Pesanan bergerak dari kasir ke dapur

Pesanan QR dan POS masuk ke satu antrean. Kasir melihat sumber pesanan, meja, pembayaran, dan tahap pengerjaan; dapat menerima, melunasi, menyelesaikan, atau membatalkan sesuai status. Dapur melihat tiket yang memuat item, varian, dan catatan, mendapat pembaruan berkala serta bunyi saat pesanan baru muncul, lalu menandai pesanan siap disajikan.

[![Antrean pesanan di kasir](docs/screenshots/07-pesanan-kasir.png)](docs/screenshots/07-pesanan-kasir.png)

[![Tiket antrean dapur](docs/screenshots/04-antrean-dapur.png)](docs/screenshots/04-antrean-dapur.png)

### 4. Pemilik mengelola kedai dari back office

Dashboard merangkum penjualan hari ini, jumlah transaksi, pesanan aktif, pembayaran tertunda, stok menipis, menu terlaris, dan transaksi terbaru. Laporan dapat difilter per bulan/tahun, menampilkan pendapatan harian serta menu terlaris, dan dicetak.

[![Laporan penjualan](docs/screenshots/13-laporan.png)](docs/screenshots/13-laporan.png)

Menu dapat dikelola per kategori, harga, ketersediaan, dan stok. Opsi produk mendukung varian wajib/opsional, harga tambahan, dan status tersedia/habis. Stok punya penyesuaian masuk, keluar, dan koreksi dengan riwayat mutasi; penjualan serta pembatalan juga terhubung ke mutasi stok.

| Varian menu di admin | Penyesuaian dan riwayat stok |
| :---: | :---: |
| [<img src="docs/screenshots/09-opsi-menu.png" alt="Pengaturan opsi produk" width="560">](docs/screenshots/09-opsi-menu.png) | [<img src="docs/screenshots/12-stok.png" alt="Penyesuaian dan riwayat stok" width="560">](docs/screenshots/12-stok.png) |

Setiap meja memiliki QR yang dapat dicetak. Admin bisa mengubah kapasitas dan status aktif meja, serta merotasi token sehingga QR lama tidak berlaku. Profil bisnis mengatur nama, alamat, kontak, dan footer struk; akses staf dibagi ke peran admin, kasir, dan dapur.

| Kelola meja | QR siap cetak |
| :---: | :---: |
| [<img src="docs/screenshots/10-meja-qr.png" alt="Daftar meja dan tindakan QR" width="560">](docs/screenshots/10-meja-qr.png) | [<img src="docs/screenshots/11-qr-meja.png" alt="Kartu QR meja siap cetak" width="350">](docs/screenshots/11-qr-meja.png) |

<details>
<summary><strong>Lihat layar lain:</strong> katalog admin, riwayat transaksi, pengaturan bisnis, dan login</summary>

- [Manajemen menu](docs/screenshots/08-kelola-menu.png)
- [Riwayat transaksi kasir](docs/screenshots/17-riwayat-kasir.png)
- [Pengaturan bisnis](docs/screenshots/18-pengaturan-bisnis.png)
- [Login](docs/screenshots/01-login.png)

</details>

## Di balik layar

| Bagian | Implementasi |
| --- | --- |
| **Harga dan stok yang dipercaya server** | [OrderPricingService](app/Services/OrderPricingService.php) mengambil harga, opsi, ketersediaan, dan stok dari database saat checkout; jumlah stok diperiksa dengan penguncian baris. |
| **Jejak stok** | [StockService](app/Services/StockService.php) mencatat pengurangan saat penjualan dan pengembalian saat pembatalan. |
| **Checkout tahan pengiriman ulang** | API [pesanan pelanggan](app/Controllers/Api/OrderController.php) dan [kasir](app/Controllers/Api/PosController.php) memakai idempotency key agar permintaan yang terkirim ulang tidak menggandakan pesanan. |
| **Akses sesuai peran** | Middleware membatasi area admin, kasir, dan dapur; form dan API perubahan memakai CSRF token. QR meja memiliki token yang bisa dirotasi, sementara halaman status pesanan memakai token akses tersendiri. |
| **Pengalaman browser** | Keranjang pelanggan tersimpan per meja di LocalStorage, draft POS di SessionStorage, dan [service worker](public/sw.js) menyiapkan cache aset PWA. Checkout tetap memerlukan koneksi. |

Proyek memakai pola MVC manual: routing di [App.php](app/Core/App.php), controller dan model di `app/`, view di `app/Views/`, endpoint di `app/Controllers/Api/`, dan aset di `public/assets/`. Library eksternal utama adalah [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) melalui Composer.

## Menjalankan di lokal

**Kebutuhan:** Apache dengan `mod_rewrite`, PHP 8.2+ dengan `pdo_mysql`, `fileinfo`, dan `gd`, serta MySQL/MariaDB.

1. Jalankan `composer install` di direktori proyek.
2. Salin `config/config.example.php` ke `config/config.php` dan isi koneksi database lokal.
3. Buat folder `storage/uploads`, `storage/qris`, dan `storage/logs` yang dapat ditulis web server. Jika memakai QRIS statis, simpan gambar milik Anda sebagai `storage/qris/qris-statis-tuut.png`.
4. **Hanya untuk database baru yang boleh dikosongkan**, jalankan `php database/setup.php --force`. Perintah ini menghapus lalu membuat ulang database sesuai `DB_NAME`. Untuk database berisi data, jangan gunakan `--force`.
5. Buka `http://localhost/kedai-tuut-pos/` bila proyek diletakkan di `htdocs/kedai-tuut-pos` pada XAMPP.

Seed lokal menyediakan akun demo: `admin` / `admin12345`, `kasir` / `kasir12345`, dan `dapur` / `dapur12345`. Ganti kata sandi sebelum aplikasi dibuka untuk orang lain.

> Screenshot di README menggunakan data demo sintetis dan opsi contoh; tampilan data setelah instalasi baru mengikuti `database/seed.sql`.

## Keamanan repository

`config/config.php`, dump/arsip database, file unggahan, dan gambar QRIS asli dikecualikan dari Git melalui [`.gitignore`](.gitignore). Jangan commit kredensial atau data transaksi produksi.
