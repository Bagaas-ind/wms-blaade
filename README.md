# WMS Blaade

**Warehouse Management System** berbasis Laravel untuk mengelola data gudang, produk, pemasok, transaksi persediaan, serta perencanaan pengambilan barang (*picking list*).

WMS Blaade dikembangkan sebagai aplikasi web dengan pendekatan monolith Laravel dan antarmuka Vue melalui Inertia.js. Fokus pengembangan saat ini adalah membangun fondasi pencatatan stok yang konsisten dan alur operasional gudang yang dapat dikembangkan lebih lanjut.

<p align="left">
  <a href="https://github.com/Bagaas-ind/wms-blaade/actions/workflows/ci.yml">
    <img src="https://github.com/Bagaas-ind/wms-blaade/actions/workflows/ci.yml/badge.svg" alt="WMS Quality Checks">
  </a>
</p>

> **Status: Active Development** — Fondasi transaksi stok, dashboard, autentikasi endpoint API, dan penyusunan picking list telah tersedia. Aplikasi belum ditujukan untuk operasional produksi penuh. Lihat bagian [Status Pengembangan](#status-pengembangan).

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Gambaran Modul](#gambaran-modul)
- [Alur dan Aturan Stok](#alur-dan-aturan-stok)
- [Persyaratan](#persyaratan)
- [Instalasi Lokal](#instalasi-lokal)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Pengujian](#pengujian)
- [API](#api)
- [Status Pengembangan](#status-pengembangan)
- [Keamanan](#keamanan)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

## Fitur

- **Dashboard operasional** — ringkasan produk, kategori, pemasok, transaksi, tren transaksi, stok minimum, dan transaksi terbaru.
- **Manajemen kategori** — mengelola kategori produk.
- **Manajemen pemasok** — menyimpan dan mengelola data supplier.
- **Manajemen produk** — data produk, SKU, harga, stok awal, dan batas stok minimum.
- **Transaksi persediaan** — pencatatan barang masuk dan barang keluar beserta riwayat transaksi.
- **Struktur lokasi gudang** — pemodelan lokasi bertingkat: warehouse, zone, rack, dan bin.
- **Ringkasan kapasitas lokasi** — melihat informasi kapasitas bin melalui endpoint rak.
- **Outbound picking planner** — menyusun rencana pengambilan barang dari satu atau beberapa bin berdasarkan ketersediaan stok.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Vue 3, Inertia.js 2 |
| Styling | Tailwind CSS |
| Build tool | Vite 8 |
| Autentikasi API | Laravel Sanctum |
| Database | SQLite untuk pengembangan; database lain yang didukung Laravel dapat dikonfigurasi |
| Automated checks | GitHub Actions, PHPUnit, Laravel Pint |

## Gambaran Modul

| Modul | Cakupan saat ini |
| --- | --- |
| Dashboard | Statistik operasional, tren transaksi 7 hari, stok minimum, transaksi terbaru |
| Kategori | Pengelolaan data kategori |
| Supplier | Pengelolaan data pemasok |
| Produk | Pengelolaan master produk dan stok awal |
| Transaksi | Pencatatan inbound/outbound dan riwayat transaksi |
| Lokasi | Model warehouse → zone → rack → bin dan ringkasan kapasitas |
| Outbound planning | Penyusunan picking list berdasarkan saldo stok di bin |

## Alur dan Aturan Stok

Beberapa aturan penting yang sudah diterapkan pada fondasi transaksi:

1. Stok awal produk dicatat sebagai transaksi inbound pembukaan.
2. Perubahan stok dilakukan melalui transaksi persediaan, bukan dengan mengubah saldo produk secara langsung.
3. Pencatatan transaksi dan pembaruan stok produk dilakukan dalam database transaction.
4. Baris produk dikunci saat transaksi diproses untuk mengurangi risiko dua transaksi bersamaan menggunakan saldo yang sama.
5. Produk yang memiliki riwayat transaksi atau penempatan bin tidak dapat dihapus sembarangan.
6. Picking planner dapat membagi kebutuhan barang ke beberapa bin.
7. Jika stok bin tidak mencukupi, endpoint picking list mengembalikan informasi kekurangan dan tidak membuat rencana parsial.

**Catatan arsitektur:** saldo agregat pada produk dan kuantitas pada `bin_product` belum sepenuhnya disatukan dalam satu sumber kebenaran. Karena itu, keduanya belum boleh dianggap selalu identik. Rekonsiliasi stok berbasis lokasi menjadi pekerjaan pengembangan prioritas.

## Persyaratan

Pastikan perangkat pengembangan memiliki:

- PHP **8.3 atau lebih baru**
- Composer 2
- Node.js **22 atau lebih baru**
- npm
- Ekstensi PHP dan driver database yang sesuai dengan konfigurasi Laravel

## Instalasi Lokal

### 1. Clone repository

```bash
git clone https://github.com/Bagaas-ind/wms-blaade.git
cd wms-blaade
```

### 2. Install dependency backend

```bash
composer install
```

### 3. Siapkan environment

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Windows CMD:

```cmd
copy .env.example .env
```

macOS/Linux:

```bash
cp .env.example .env
```

### 4. Siapkan database

Untuk pengembangan menggunakan SQLite, buat file database jika belum tersedia:

```bash
```

Windows PowerShell:

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

macOS/Linux:

```bash
touch database/database.sqlite
```

Pastikan konfigurasi `DB_CONNECTION` dan `DB_DATABASE` pada file `.env` mengarah ke database yang digunakan.

### 5. Generate application key dan jalankan migration

```bash
php artisan key:generate
php artisan migrate --seed
```

### 6. Install dependency frontend dan build

```bash
npm ci
npm run build
```

## Menjalankan Aplikasi

Untuk menjalankan lingkungan pengembangan:

```bash
composer run dev
```

Jika ingin menjalankan proses secara terpisah, gunakan terminal berbeda:

```bash
php artisan serve
```

```bash
npm run dev
```

Buka alamat lokal yang ditampilkan oleh Laravel development server pada browser.

## Pengujian

Jalankan automated test:

```bash
php artisan test
```

Periksa format kode PHP:

```bash
vendor/bin/pint --test
```

Build frontend untuk memastikan aset produksi dapat dibuat:

```bash
npm run build
```

### Continuous Integration

Workflow GitHub Actions pada `.github/workflows/ci.yml` menjalankan:

- PHPUnit/Laravel feature tests.
- Pemeriksaan format PHP pada file yang dipelihara dalam cakupan workflow.
- Instalasi dependency frontend.
- Production build menggunakan Vite.

Lihat tab [GitHub Actions](https://github.com/Bagaas-ind/wms-blaade/actions) untuk hasil pemeriksaan terbaru. Badge di bagian atas README menunjukkan status workflow.

## API

Endpoint API berikut dilindungi middleware `auth:sanctum`.

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| `GET` | `/api/racks` | Mengambil ringkasan kapasitas lokasi rak/bin |
| `GET` | `/api/outbound/{id}/picking-list` | Membuat rencana pengambilan barang berdasarkan stok bin |

Endpoint picking list saat ini merupakan **perencana pengambilan**, bukan proses outbound yang menyelesaikan pengeluaran stok. Konfirmasi picking, reservasi, dispatch, dan pembatalan belum tersedia sebagai satu workflow lengkap.

## Status Pengembangan

WMS Blaade masih dalam tahap pengembangan aktif. Berikut gambaran cakupan saat ini dan pekerjaan yang masih diperlukan.

### Sudah tersedia

- Fondasi master data kategori, supplier, dan produk.
- Pencatatan transaksi inbound dan outbound pada saldo produk.
- Validasi agar transaksi outbound tidak membuat stok produk negatif.
- Dashboard dengan data operasional.
- Model struktur lokasi warehouse, zone, rack, dan bin.
- Endpoint ringkasan kapasitas lokasi.
- Fondasi outbound picking list dengan alokasi dari beberapa bin.
- Proteksi autentikasi pada endpoint API gudang.
- Automated tests dan workflow CI.

### Dalam pengembangan / belum lengkap

- **Rekonsiliasi stok per bin:** menyatukan saldo produk dan saldo lokasi agar memiliki sumber kebenaran yang konsisten.
- **Inbound receiving:** penerimaan barang, pemilihan bin tujuan, validasi kapasitas, dan pembaruan stok lokasi.
- **Outbound end-to-end:** pembuatan permintaan, reservasi, konfirmasi picking, pengurangan stok per bin, dispatch, dan pembatalan.
- **Master lokasi:** antarmuka CRUD warehouse, zone, rack, dan bin serta proses perpindahan stok.
- **Role dan permission:** pemisahan hak akses admin, supervisor, dan operator.
- **Audit trail:** pencatatan perubahan master data, perpindahan stok, dan aktivitas administratif.
- **Kesiapan produksi:** pengujian beban, backup/restore, monitoring, logging, dan review keamanan.

Jangan gunakan aplikasi ini sebagai satu-satunya catatan persediaan gudang produksi sebelum pekerjaan kritis di atas diselesaikan dan diuji pada lingkungan yang sesuai.

## Keamanan

- Jangan commit file `.env`, password, token, API key, atau data operasional.
- Ganti seluruh kredensial dan konfigurasi default sebelum deployment.
- Jangan gunakan data seed sebagai data operasional produksi.
- Terapkan role dan permission sebelum memberikan akses kepada banyak pengguna.
- Siapkan backup database dan uji proses pemulihannya.
- Laporkan kerentanan keamanan secara privat kepada maintainer, bukan dengan mempublikasikan detail eksploitasi.

## Kontribusi

Kontribusi, laporan bug, dan saran pengembangan sangat dipersilakan.

1. Fork repository.
2. Buat branch baru untuk perubahan.
3. Sertakan test untuk perubahan perilaku jika memungkinkan.
4. Jalankan test dan pemeriksaan build sebelum mengirim pull request.
5. Jelaskan tujuan perubahan dan dampaknya pada alur persediaan.

## Lisensi

File lisensi terpisah belum tersedia pada repository. Walaupun metadata Composer saat ini mencantumkan MIT, ketentuan penggunaan dan redistribusi proyek sebaiknya dianggap belum ditetapkan sampai file lisensi resmi ditambahkan.

---

Dikembangkan dan dipelihara oleh **[Bagaas-ind](https://github.com/Bagaas-ind)**.
