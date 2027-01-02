# PanganLestari (`panganlestari.id`)

Platform *hyperlocal food-rescue* bahan baku segar berlebih di 15 kecamatan Kota Makassar (SDG 12.3) — **Kelompok 2** (Steve Alberto, Jonathan Mathew, Steven Wijaya).

## Prasyarat

- **PHP `>= 8.3`** (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- **Composer 2**, **Node.js `>= 20` & npm**, dan **MySQL / MariaDB**

## Setup Lokal

1. Pasang dependensi PHP & JavaScript:
   ```bash
   composer install
   npm install
   ```
2. Salin konfigurasi environment dan buat `APP_KEY`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Buat database MySQL bernama `panganlestari` lalu sesuaikan `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
4. Jalankan migrasi, seeder data awal (role, kategori, dan akun demo khusus `APP_ENV=local`), serta tautan storage untuk foto produk/laporan:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
5. Jalankan server lokal, compiler aset Vite, dan scheduler kedaluwarsa otomatis (di 3 terminal terpisah):
   ```bash
   php artisan serve
   npm run dev
   php artisan schedule:work
   ```

> **Produksi / Server:** Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, dan isi `TRUSTED_PROXIES` hanya dengan IP proxy hosting (biarkan kosong jika server diakses langsung tanpa reverse proxy), serta isi `ADMIN_PHONE` dan `ADMIN_PASSWORD` di `.env` sebelum menjalankan `php artisan migrate --seed` (akun demo `DemoSeeder` tidak akan dibuat di luar `local`). Setelah konfigurasi selesai di server, jalankan `npm run build`, `php artisan optimize`, dan pasang cron scheduler berikut agar pesanan & produk kedaluwarsa diproses tiap menit:
> ```cron
> * * * * * cd /path-ke-proyek && php artisan schedule:run >> /dev/null 2>&1
> ```
> Untuk Firebase Storage (`MEDIA_DRIVER=firebase`), simpan `firebase-service-account.json` di `storage/app/` (**jangan pernah di-commit**).

## Akun Demo (`APP_ENV=local`)

- **Pembeli:** `081345678910` / `password123`
- **Penjual (Lapak Daeng Rani):** `081234567890` / `password123`
- **Admin:** `081111111111` / `password123`

## Pengujian Lokal

Selalu gunakan `composer test` (otomatis membersihkan cache konfigurasi sebelum menjalankan tes di SQLite `:memory:`):

```bash
composer test
npm run build
```

> Jangan jalankan `php artisan test` langsung setelah `php artisan optimize` tanpa `php artisan config:clear` terlebih dahulu.
