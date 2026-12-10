# WMS — Warehouse Management System

Aplikasi web manajemen gudang berbasis Laravel dengan antarmuka Inertia + Vue. Repository ini berisi fondasi pengelolaan master data gudang, produk, supplier, kategori, lokasi/bin, dan transaksi stok masuk/keluar.

> **Status:** pengembangan / prototipe. Dokumentasi ini menjelaskan struktur dan alur yang tampak pada source saat ini; bukan pernyataan bahwa seluruh proses gudang sudah siap digunakan di lingkungan produksi.

## Teknologi

- PHP 8.3+
- Laravel 13
- Inertia.js 2
- Vue 3
- Vite 8
- Tailwind CSS
- Database default pada `.env.example`: SQLite (dapat disesuaikan melalui konfigurasi Laravel)

## Modul yang terlihat pada source

- **Dashboard:** ringkasan jumlah produk, kategori, supplier, transaksi, indikator stok minimum, dan transaksi terbaru.
- **Kategori:** pengelompokan produk.
- **Supplier:** data pemasok.
- **Produk:** data barang dan informasi stok.
- **Transaksi:** pencatatan stok masuk (`in`) dan stok keluar (`out`), pencarian, filter tanggal, dan paginasi.
- **Rack/Bin:** endpoint pembacaan kapasitas bin dan estimasi tingkat keterisian berdasarkan relasi produk-bin.

Alur transaksi yang tersedia memvalidasi produk, tipe transaksi, kuantitas, tanggal, dan ketersediaan stok sebelum menambah atau mengurangi stok produk.

## Menjalankan secara lokal

### Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- SQLite atau database lain yang didukung Laravel

### Instalasi

```bash
git clone https://github.com/Bagaas-ind/wms-blaade.git
cd wms-blaade
composer install
```

Salin environment file:

PowerShell:

```powershell
Copy-Item .env.example .env
```

Windows CMD:

```cmd
copy .env.example .env
```

macOS / Linux:

```bash
cp .env.example .env
```

Buat application key dan siapkan database SQLite bila menggunakan konfigurasi default:

```bash
php artisan key:generate
```

Pastikan file database SQLite tersedia sesuai nilai `DB_DATABASE` pada `.env`, lalu jalankan:

```bash
php artisan migrate --seed
npm install
npm run build
composer run dev
```

Buka URL lokal yang ditampilkan oleh perintah development. Untuk menggunakan MySQL, ubah `DB_CONNECTION`, host, port, nama database, username, dan password di `.env` sebelum menjalankan migration.

## Pemeriksaan

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

Jalankan pemeriksaan tersebut setelah perubahan. Status lolos belum diklaim dalam dokumentasi ini; hasil harus diverifikasi pada environment lokal/CI.

## Struktur penting

```text
app/
  Http/Controllers/   Controller aplikasi
  Models/             Model domain
database/
  migrations/         Struktur tabel
  seeders/            Data awal pengembangan
resources/js/Pages/   Halaman Inertia + Vue
routes/               Route web dan API
tests/                Pengujian Laravel
```

## Batasan dan pekerjaan lanjutan

- `OutboundController` saat ini masih berupa placeholder; jangan menganggap modul outbound terpisah sudah selesai hanya dari nama filenya.
- Sebelum penggunaan operasional, transaksi stok perlu ditinjau untuk konsistensi konkurensi (database transaction dan row locking), audit trail, serta validasi otorisasi.
- Perlu pengujian integrasi untuk mencegah stok negatif ketika beberapa transaksi keluar terjadi bersamaan.
- Perlu kebijakan role/permission yang eksplisit untuk membatasi pengelolaan master data dan transaksi.
- Perlu validasi kapasitas bin saat pemindahan stok, aturan satuan, dan rekonsiliasi stok fisik.
- Seeder bawaan berisi akun contoh pengembangan; tinjau dan ganti sebelum deployment. Jangan memakai data atau kredensial development di produksi.

## Keamanan

Jangan commit file `.env`, kredensial database, token, atau data gudang milik organisasi. Gunakan `.env.example` hanya untuk nama variabel dan nilai placeholder. Laporkan kerentanan secara privat kepada maintainer, bukan dengan memublikasikan data sensitif pada issue.

## Lisensi

Periksa file `LICENSE` atau metadata lisensi repository sebelum menggunakan ulang atau mendistribusikan proyek.
