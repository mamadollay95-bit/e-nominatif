# E-Nominatif — Verifikasi Biaya Promosi & Entertainment (Laravel)

Aplikasi web full-stack berbasis **Laravel + Blade + Tailwind CSS + Alpine.js** untuk pengajuan, validasi lampiran, approval satu akun **PIC CTXD**, pencocokan key rekonsiliasi (`Kas Merah`, `Voucher MDAX`, `Ref/BPH`), penerbitan **Nomor Verifikasi Pajak (NVP)**, dan ekspor/impor CSV sesuai template pajak:

- **Biaya Promosi Perusahaan:** PMK-02/PMK.03/2010
- **Biaya Entertainment:** SE-27/PJ.22/1986

---

## Akun Demo

Kata sandi seluruh akun demo: **`password`**

| Email | Nama | Peran | Departemen |
| --- | --- | --- | --- |
| `user@example.test` | Budi Santoso | User | Commercial & Channel |
| `pic@example.test` | Sari Wulandari | PIC CTXD | Corporate Tax & Compliance |
| `approver@example.test` | Hendra Wijaya | Tim CTXD | Corporate Tax & Compliance |
| `admin@example.test` | Rina Kartika | Admin | IT & Tax Governance |

---

## Menjalankan Secara Lokal

1. Instal dependensi PHP & frontend:
   ```bash
   composer install
   npm install
   npm run build
   ```
2. Siapkan `.env` & database SQLite:
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   ```
3. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000`.

4. Jalankan pengujian otomatis:
   ```bash
   php artisan test
   ```

---

## Upload ke GitHub & Deploy Online di Vercel

Proyek ini sudah dilengkapi konfigurasi **`vercel.json`**, **`api/index.php`**, dan **`.vercelignore`** menggunakan runtime `vercel-php@0.7.4` (PHP 8.3).

### 1. Push ke GitHub
```bash
git init
git add .
git commit -m "Initial commit: E-Nominatif Laravel app"
git branch -M main
git remote add origin https://github.com/<username>/<repo-anda>.git
git push -u origin main
```

### 2. Siapkan Database PostgreSQL (Rekomendasi untuk Vercel)
Karena filesystem Vercel bersifat *read-only* (selain `/tmp` yang sementara), gunakan database PostgreSQL gratis seperti **Neon** (`neon.tech`) atau **Supabase**:
1. Buat database PostgreSQL baru dan salin connection string (`postgresql://...`).
2. Jalankan migrasi & seeder dari lokal ke PostgreSQL tersebut sekali saja:
   ```bash
   DB_CONNECTION=pgsql DB_URL="postgresql://user:pass@host:5432/db?sslmode=require" php artisan migrate --seed --force
   ```

### 3. Deploy di Vercel
1. Buka [vercel.com](https://vercel.com), klik **Add New → Project**, lalu pilih repository GitHub Anda.
2. Pada bagian **Environment Variables**, tambahkan:
   - `APP_KEY`: salin hasil `php artisan key:generate --show` (contoh: `base64:...`)
   - `APP_URL`: URL deployment Vercel Anda (contoh: `https://e-nominatif.vercel.app`)
   - `DB_CONNECTION`: `pgsql`
   - `DB_URL`: connection string PostgreSQL Neon/Supabase Anda
   - `DB_SSLMODE`: `require`
3. Klik **Deploy**.

> **Catatan Mode Demo Tanpa PostgreSQL:** Jika Anda melakukan deploy tanpa mengatur `DB_CONNECTION` / `DB_URL`, `api/index.php` otomatis membuat SQLite sementara di `/tmp/database.sqlite` dan menjalankan migrasi + seeder agar aplikasi tetap bisa dicoba secara langsung (data di `/tmp` bersifat sementara).
