# PanganLestari (`panganlestari.id`)

Platform *hyperlocal food-rescue* bahan baku segar berlebih di 15 kecamatan Kota Makassar (SDG 12.3) — **Kelompok 2** (Steve Alberto, Jonathan Mathew, Steven Wijaya).

## Setup Lokal (4 Perintah)

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# Sesuaikan DB_* di .env lalu jalankan (setelah Steven push migrations):
# php artisan migrate --seed
npm run dev   # di terminal lain: php artisan serve
```

> Untuk Firebase Storage (`MEDIA_DRIVER=firebase`), simpan file `firebase-service-account.json` di `storage/app/` (sudah masuk `.gitignore`, **jangan pernah di-commit**).

## Branch Tim (Anti-Bottleneck & Anti-Konflik)

| Anggota | Branch | Area Kerja |
| --- | --- | --- |
| Steve Alberto | `feat/fe-buyer-auth` (+ Fase 0 `develop`) | `resources/views/auth`, `buyer`, `components/buyer`, `resources/js/floating-cart.js`, `routes/web_auth.php`, `routes/web_buyer.php` |
| Jonathan Mathew | `feat/fe-seller-admin` | `resources/views/seller`, `stores`, `admin`, `components/seller`, `routes/web_seller_admin.php` |
| Steven Wijaya | `feat/backend-core-api` | `app/Models`, `app/Services`, `app/Support`, `app/Http/*`, `app/Console/Commands`, `database/*`, `routes/api.php`, `config/media.php` |

## Acuan Resmi Kelompok

- **Timeline, Alur Git & 3 Master Prompt:** https://docs.google.com/document/d/1MtTK1XY2k2Zp3ShxTtHCX72y1Mg-1HoYtBT8YZK_VwI/edit?tab=t.speqbaqoqvgv
- **API Specification (25 endpoint `/api/v1`):** https://docs.google.com/document/d/1uDhIk1HwdxGFhnPodjE2Sqa6I3rK_V1BtWPxb5e3y9M/edit?tab=t.2satbv1ge3wd
- **ERD 10 Tabel & 4 Flowchart Miro:** https://miro.com/app/board/uXjVECPjPYU=/
- **Figma (`mockup` node-id=`61:2`):** https://www.figma.com/design/j50A8pKUL3GkkCE17EssI3/Untitled?node-id=61-2
