# WMS Blaade — Warehouse Management System

WMS Blaade adalah aplikasi web untuk mengelola master data gudang, katalog produk, pergerakan stok, dan informasi lokasi penyimpanan. Proyek dibangun sebagai aplikasi Laravel dengan antarmuka Inertia.js + Vue 3.

> **Status proyek: active development.** Fondasi transaksi stok, dashboard operasional, autentikasi API, dan perencanaan picking sudah dikembangkan. Alur gudang end-to-end belum dinyatakan siap produksi; lihat bagian [batasan saat ini](#batasan-yang-masih-harus-diselesaikan).

## Teknologi

- PHP 8.3+
- Laravel 13
- Inertia.js 2 dan Vue 3
- Vite 8 dan Tailwind CSS
- SQLite untuk pengembangan awal; database produksi dapat menggunakan MySQL/PostgreSQL yang didukung Laravel
- Laravel Sanctum untuk autentikasi endpoint API

## Modul

| Modul | Fitur saat ini |
| --- | --- |
| Dashboard | Statistik produk, kategori, supplier, transaksi, tren transaksi 7 hari, stok minimum, transaksi terbaru |
| Kategori | CRUD kategori produk |
| Supplier | CRUD data pemasok |
| Produk | CRUD master produk, SKU, harga, stok awal, batas stok minimum |
| Transaksi | Barang masuk/keluar, pencarian, filter tanggal, riwayat dan cetak bukti transaksi |
| Lokasi gudang | Struktur warehouse → zone → rack → bin dan ringkasan kapasitas bin |
| Outbound planning | Data permintaan outbound dan endpoint penyusunan picking list berdasarkan stok di bin |

## Aturan stok

- Stok awal produk yang lebih besar dari nol dicatat sebagai transaksi inbound pembukaan.
- Perubahan stok setelah produk dibuat dilakukan melalui transaksi, bukan dengan mengedit kolom stok secara langsung.
- Pencatatan inbound/outbound dan pembaruan stok produk dijalankan dalam database transaction.
- Baris produk dikunci saat transaksi diproses agar dua permintaan outbound yang bersamaan tidak membaca saldo stok yang sama.
- Penghapusan produk ditolak jika produk sudah memiliki riwayat transaksi atau penempatan bin.
- Picking list dapat mengambil kebutuhan barang dari beberapa bin dan menyusun urutan berdasarkan sequence rak. Jika stok pada bin tidak cukup, endpoint mengembalikan detail kekurangan alih-alih menghasilkan daftar parsial.

## Menjalankan secara lokal

### Persyaratan

- PHP 8.3+
- Composer 2
- Node.js 22 atau lebih baru
- npm
- SQLite atau database lain yang didukung Laravel

### Instalasi

\`\`\`bash
git clone https://github.com/Bagaas-ind/wms-blaade.git
cd wms-blaade
composer install
\`\`\`

Buat file environment:

PowerShell:

\`\`\`powershell
Copy-Item .env.example .env
\`\`\`

Windows CMD:

\`\`\`cmd
copy .env.example .env
\`\`\`

macOS/Linux:

\`\`\`bash
cp .env.example .env
\`\`\`

Buat application key dan database SQLite bila memakai konfigurasi default:

\`\`\`bash
php artisan key:generate
\`\`\`

Pastikan file database sesuai konfigurasi \`DB_DATABASE\`, lalu jalankan:

\`\`\`bash
php artisan migrate --seed
npm install
npm run build
composer run dev
\`\`\`

## Pemeriksaan kualitas

\`\`\`bash
php artisan test
vendor/bin/pint --test
npm run build
\`\`\`

GitHub Actions menjalankan automated tests, pemeriksaan format PHP, dan production build pada push serta pull request ke branch \`main\`. Periksa tab Actions untuk status terbaru; status CI tidak diasumsikan lulus hanya karena workflow sudah tersedia.

## API

Endpoint API gudang menggunakan middleware \`auth:sanctum\`. Untuk aplikasi SPA berbasis session, middleware stateful Sanctum diaktifkan pada bootstrap Laravel.

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | \`/api/racks\` | Ringkasan kapasitas bin |
| GET | \`/api/outbound/{id}/picking-list\` | Rencana pengambilan barang berdasarkan stok bin |

Endpoint picking list saat ini hanya menyusun rencana pengambilan. Proses konfirmasi picking, pengurangan stok per bin, dispatch, dan pembatalan outbound belum menjadi alur operasional lengkap.

## Batasan yang masih harus diselesaikan

- **Rekonsiliasi stok produk dan stok bin:** saldo produk dan kuantitas pada pivot \`bin_product\` belum dikelola oleh satu ledger lokasi yang sama. Jangan menganggap angka pada dua sumber ini otomatis selalu sama.
- **Inbound berbasis lokasi:** penerimaan barang belum memiliki workflow lengkap untuk memilih bin, memvalidasi kapasitas, dan memperbarui saldo lokasi.
- **Outbound end-to-end:** permintaan, picking confirmation, reservasi stok, dispatch, dan pembatalan belum tersedia sebagai satu workflow lengkap.
- **Master lokasi:** model dan struktur tabel warehouse/zone/rack/bin sudah ada, tetapi UI CRUD dan aturan pemindahan stok antarlokasi masih perlu dibangun.
- **Role dan permission:** saat ini autentikasi tersedia, tetapi pembagian hak akses admin, supervisor, dan operator belum diterapkan secara granular.
- **Audit trail:** riwayat transaksi stok tersedia, tetapi audit perubahan master data, perpindahan bin, dan aksi administratif masih perlu ditambahkan.
- **Operasional produksi:** perlu pengujian beban, backup/restore, logging/monitoring, kebijakan retensi, dan review keamanan sebelum dipakai untuk data gudang sungguhan.

## Keamanan

- Jangan commit \`.env\`, kredensial, token, atau data operasional.
- Jangan gunakan akun seed untuk deployment produksi.
- Batasi akses aplikasi melalui autentikasi dan tambahkan role/permission sebelum dipakai banyak operator.
- Lakukan backup database dan uji prosedur pemulihan secara berkala.
- Laporkan temuan keamanan secara privat kepada maintainer.

## Lisensi

Belum ada file lisensi proyek pada repository ini. Jangan mengasumsikan proyek dapat digunakan ulang atau didistribusikan dengan lisensi open-source sebelum lisensi ditetapkan.

---

Maintained by [Bagaas-ind](https://github.com/Bagaas-ind).
