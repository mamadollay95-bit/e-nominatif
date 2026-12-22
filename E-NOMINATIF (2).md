# E-Nominatif — Verifikasi Biaya Promosi & Entertainment

Dokumentasi lengkap (transkrip teknis & fungsional) aplikasi **E-Nominatif**, sistem web full-stack untuk pengajuan, validasi lampiran, approval satu akun **PIC CTXD**, dan penerbitan **Nomor Verifikasi Pajak (NVP)** atas *Biaya Promosi Perusahaan* (PMK-02/PMK.03/2010) dan *Biaya Entertainment* (SE-27/PJ.22/1986).

---

## 1. Ringkasan Aplikasi

| Atribut | Detail |
| --- | --- |
| **Nama Aplikasi** | E-Nominatif — Verifikasi Biaya Promosi & Entertainment |
| **Tujuan** | Mengelola siklus verifikasi biaya promosi & entertainment, pencocokan key rekonsiliasi (Kas Merah, Voucher MDAX, Ref/BPH, NVP), serta ekspor/impor CSV sesuai urutan template pajak |
| **Arsitektur** | React SPA (Vite) + Express REST API (`server.ts`) dengan penyimpanan file JSON (`data/store.json`) |
| **Bahasa Antarmuka** | Bahasa Indonesia (`lang="id"`) |
| **Port Server** | `3000` (`0.0.0.0:3000`) |

---

## 2. Tech Stack & Dependensi

- **Frontend:** React `^19.0.1`, Vite `^8.3.0`, Tailwind CSS `^4.3.3` (`@tailwindcss/vite`), `lucide-react` `^0.546.0`, TypeScript `^7.0.2`
- **Backend:** Express `^4.21.2`, `dotenv` `^17.2.3`, `tsx` `^4.21.0` (dev), Node.js native modules (`node:crypto`, `node:fs`, `node:path`, `node:url`)
- **Build & Tooling:** `esbuild`, `autoprefixer`, `@google/genai` (terdaftar di `package.json`, tidak dipanggil pada alur aplikasi saat ini)

### Skrip `package.json`

| Perintah | Deskripsi |
| --- | --- |
| `npm run dev` | Menjalankan server Express + Vite middleware via `tsx server.ts` |
| `npm run build` | Membangun bundle frontend produksi ke `dist/` (`vite build`) |
| `npm run start` | Menjalankan server produksi (`node server.ts`) |
| `npm run lint` | Pengecekan tipe TypeScript (`tsc --noEmit`) |
| `npm run clean` | Menghapus `dist/` dan `server.js` |

---

## 3. Struktur Proyek

```text
/
├── index.html                        # Entry HTML, metadata OG/Twitter, font Google
├── metadata.json                     # Nama & deskripsi applet
├── package.json                      # Dependensi & skrip npm
├── server.ts                         # Backend Express, auth, validasi, REST API, Vite middleware
├── server/
│   └── seedData.ts                   # 4 akun demo, 32 data pengajuan awal, dan feed aktivitas
├── data/
│   └── store.json                    # Penyimpanan persisten JSON (auto-generated saat boot)
├── src/
│   ├── main.tsx                      # Bootstrap React root
│   ├── index.css                     # Tailwind CSS v4 (@import "tailwindcss"), tema font, @media print
│   ├── types.ts                      # Tipe TypeScript, enum-union status, master konstanta default
│   ├── App.tsx                       # State auth, meta, navigasi antar halaman SPA
│   ├── lib/
│   │   ├── api.ts                    # Client fetch wrapper + Bearer token storage
│   │   ├── exportCsv.ts              # Ekspor CSV sesuai urutan template pajak, template impor, parser CSV
│   │   └── format.ts                 # Format Rupiah, ukuran file, tanggal Indonesia, STATUS_META
│   └── components/
│       ├── LoginView.tsx             # Halaman login split-screen + daftar akun demo
│       ├── TopNav.tsx                # Header navigasi sticky 3 zona + tombol Keluar
│       ├── DashboardView.tsx         # 6 kartu status, antrean tindakan, nominal terverifikasi, cari key, aktivitas
│       ├── SubmissionListView.tsx    # Daftar pengajuan, scope switch, filter tanggal/status/kategori, ekspor CSV, pagination
│       ├── SubmissionFormView.tsx    # Form buat/edit pengajuan, tabel nominatif, impor/unduh template CSV, upload lampiran
│       ├── SubmissionDetailView.tsx  # Stepper alur 6 tahap, aksi PIC/Approver/Admin, preview lampiran, cetak resmi, void/reject
│       └── AdminView.tsx             # Manajemen pengguna, master jenis promosi/entertainment & departemen, kepatuhan & format NVP
```

---

## 4. Peran Pengguna & Akun Demo

Password semua akun demo: **`password`**

| Email | Nama | Peran (`role`) | Label Tampilan | Departemen | Hak Akses Utama |
| --- | --- | --- | --- | --- | --- |
| `user@example.test` | Budi Santoso | `user` | User | Commercial & Channel | Buat/edit/hapus draft, ajukan ke CTXD, perbaiki revisi, lihat & ekspor daftar pengajuan |
| `pic@example.test` | Sari Wulandari | `pic` | PIC CTXD | Corporate Tax & Compliance | **Alur 1 akun:** validasi lampiran, input Voucher MDAX & Ref/BPH, minta revisi, tolak, **approve**, terbitkan NVP (auto/manual), dan void NVP |
| `approver@example.test` | Hendra Wijaya | `approver` | Tim CTXD | Corporate Tax & Compliance | Kompatibilitas peran approval: review pengajuan `menunggu_approval` / `disetujui`, approve, terbitkan NVP, minta revisi, tolak, void |
| `admin@example.test` | Rina Kartika | `admin` | Admin | IT & Tax Governance | Seluruh wewenang verifikasi + halaman **Admin** (pengguna, master data, kunci periode, guard kepatuhan, format NVP) |

### Mekanisme Autentikasi
- Login melalui `POST /api/auth/login` menghasilkan UUID token yang disimpan di memori server (`sessions = new Map<string, string>()`).
- Client menyimpan token di `localStorage` (jika *Ingat saya* dicentang) atau `sessionStorage` dengan key `enominatif_token`.
- Setiap endpoint terproteksi memvalidasi header `Authorization: Bearer <token>` melalui middleware `requireAuth`; rute `/api/admin/*` juga memeriksa `requireAdmin`.

---

## 5. Status & Alur Kerja (Single-Account PIC CTXD)

### Daftar Status (`SubmissionStatus`)

| Status | Label Pendek | Label Lengkap | Warna Badge |
| --- | --- | --- | --- |
| `draft` | Draft | Draft | Slate |
| `menunggu_validasi` | Menunggu validasi | Menunggu validasi PIC | Sky |
| `perlu_revisi` | Perlu revisi | Perlu revisi | Amber |
| `menunggu_approval` | Menunggu approval | Menunggu approval | Indigo |
| `disetujui` | Disetujui | Disetujui, nomor belum terbit | Emerald |
| `terverifikasi` | Terverifikasi | Terverifikasi | Emerald |
| `ditolak` | Ditolak | Ditolak | Red |
| `dibatalkan` | Dibatalkan | Dibatalkan (Void) | Slate |

### Diagram Alur

```text
[User] Buat pengajuan (draft)
   │
   ├── Simpan draft ──► draft (bisa diedit / dihapus)
   │
   └── Ajukan ke CTXD (wajib minimal 1 invoice atau surat)
           │
           ▼
   menunggu_validasi
           │
           ├── [PIC CTXD] Validasi, Approve & Terbitkan NVP (1 klik) ──► terverifikasi
           │
           ├── [PIC CTXD] Simpan validasi saja (+ MDAX & Ref/BPH) ──► menunggu_approval
           │       │
           │       ├── [PIC CTXD / Approver / Admin] Approve & Terbitkan NVP ──► terverifikasi
           │       ├── [PIC CTXD / Approver / Admin] Approve saja ──► disetujui
           │       │       │
           │       │       └── Terbitkan Nomor Verifikasi Pajak ──► terverifikasi
           │       ├── Minta revisi ──► perlu_revisi ──► [User edit & ajukan ulang]
           │       └── Tolak permanen ──► ditolak
           │
           ├── Minta revisi (catatan wajib) ──► perlu_revisi
           └── Tolak permanen (alasan wajib) ──► ditolak

   terverifikasi
           │
           └── [PIC CTXD / Approver / Admin] Void (alasan wajib, periode belum dikunci) ──► dibatalkan
```

### Format Nomor Verifikasi Pajak (NVP)
- Default: `NVP/CTL/{YYYY}/{MM}/{SEQ}` (dapat diubah di **Admin → Kepatuhan & Periode**).
- Placeholder yang didukung:
  - `{YYYY}` — tahun 4 digit (contoh: `2026`)
  - `{YY}` — tahun 2 digit (contoh: `26`)
  - `{MM}` — bulan 2 digit (`01`–`12`)
  - `{DD}` — tanggal 2 digit (`01`–`31`)
  - `{SEQ}` — nomor urut 4 digit auto-increment (`nextNvpSeq`, dimulai dari `15` pada seed)
- PIC CTXD juga dapat mengisi **Nomor Verifikasi Pajak kustom** secara opsional; server otomatis menolak duplikat dengan pengajuan lain yang tidak berstatus `dibatalkan`.

---

## 6. Model Data Utama (`src/types.ts`)

### `Submission`
| Field | Tipe | Keterangan |
| --- | --- | --- |
| `id` | `string` | Identifier huruf kecil dari kode (contoh: `enm-00033`) |
| `code` | `string` | Kode unik berformat `ENM-00001` |
| `category` | `'promosi' \| 'entertainment'` | Kategori biaya |
| `title` | `string` | Judul pengajuan |
| `activityDate` | `string` | Tanggal kegiatan (`YYYY-MM-DD`) |
| `kasMerahNo` | `string` | Key rekonsiliasi: Nomor Kas Merah |
| `description` | `string` | Deskripsi / keterangan pengajuan |
| `submitterId` / `submitterName` | `string` | Identitas pengaju |
| `recipients` | `NominatifRecipient[]` | Baris daftar nominatif |
| `totalAmount` | `number` | Jumlah seluruh `nominal` penerima |
| `attachments` | `SubmissionAttachment[]` | Lampiran (`invoice`, `surat`, `pendukung`; PDF/JPG/PNG; maks 5 MB) |
| `status` | `SubmissionStatus` | Status workflow saat ini |
| `voucherMdaxNo?` | `string` | Key rekonsiliasi: Nomor Voucher MDAX |
| `refBphNo?` | `string` | Key rekonsiliasi: Nomor Ref / BPH |
| `verificationNumber?` | `string` | Nomor Verifikasi Pajak (NVP) |
| `revisionNote?` / `rejectReason?` / `voidReason?` | `string` | Catatan revisi / alasan tolak / alasan void |
| `submittedAt?` / `validatedAt?` / `approvedAt?` / `verifiedAt?` | `string` | Timestamp ISO setiap tonggak |
| `createdAt` / `updatedAt` | `string` | Timestamp audit |
| `history` | `SubmissionHistoryEntry[]` | Riwayat kronologis tindakan |

### `NominatifRecipient`
- **Field bersama:** `id`, `tanggal`, `alamat`, `nominal` (*Nilai Rp*), `keterangan`
- **Khusus Promosi:** `identitas` (NPWP/NIK), `namaPenerima`, `bentukJenisBiaya`, `pphDipotong`, `nomorBupot`
- **Khusus Entertainment:** `tempat`, `jenis`, `namaRelasi`, `jabatan`, `namaPerusahaan`, `jenisUsaha`

### `SystemSettings`
| Field | Default | Deskripsi |
| --- | --- | --- |
| `lockedBeforeDate` | `''` | Tanggal batas kunci periode pajak (`YYYY-MM-DD`); tanggal kegiatan `<=` nilai ini diblokir |
| `duplicateKeyGuard` | `true` | Cegah duplikat Kas Merah, Voucher MDAX, dan Ref/BPH pada pengajuan aktif |
| `strictTaxIdValidation` | `true` | Wajibkan kolom `Identitas` promosi berisi 15–16 digit angka (NPWP/NIK) |
| `approvalThresholdAmount` | `50000000` | Ambang nilai tinggi (Rp 50.000.000) untuk menampilkan peringatan tinjauan di halaman detail |
| `nvpFormat` | `'NVP/CTL/{YYYY}/{MM}/{SEQ}'` | Template otomatis Nomor Verifikasi Pajak |

---

## 7. Master Data Default

### Bentuk & Jenis Biaya Promosi (`PROMOSI_TYPES` — 13 item)
1. `BIAYA PERIKLANAN MEDIA CETAK`
2. `BIAYA PERIKLANAN MEDIA ELEKTRONIK`
3. `BIAYA PERIKLANAN MEDIA LUAR RUANG`
4. `JASA PERIKLANAN DIGITAL`
5. `BIAYA PAMERAN PRODUK & SEWA BOOTH`
6. `BIAYA PENGENALAN PRODUK BARU`
7. `BIAYA SPONSORSHIP ACARA`
8. `BIAYA PENYELENGGARAAN EVENT`
9. `BARANG PROMOSI & MERCHANDISE`
10. `CETAK BANNER & BROSUR PROMOSI`
11. `PRODUKSI VIDEO & KONTEN PROMOSI`
12. `BRANDING ARMADA & DISPLAY`
13. `KONSUMSI ACARA PROMOSI`

### Jenis Biaya Entertainment (`ENTERTAINMENT_TYPES` — 14 item)
1. `JAMUAN MAKAN`
2. `PEMBELIAN SNACK`
3. `KONSUMSI MEETING`
4. `PEMBELIAN BARANG`
5. `PEMBELIAN VOUCHER BELANJA`
6. `BUNGA PAPAN`
7. `BINGKISAN`
8. `PAPAN BUNGA`
9. `PEMBELIAN TIKET ACARA`
10. `PEMBELIAN TIKET PERJALANAN`
11. `PEMBELIAN SMARTWATCH`
12. `PEMBELIAN HAMPERS`
13. `BINGKISAN CENDRAMATA`
14. `KARAOKE`

### Departemen Default (`DEFAULT_DEPARTMENTS` — 6 item)
1. `Commercial & Channel`
2. `Marketing & Brand`
3. `Enterprise Sales`
4. `Operations & Fleet`
5. `Corporate Tax & Compliance`
6. `IT & Tax Governance`

---

## 8. Template & Ekspor CSV (`src/lib/exportCsv.ts`)

Seluruh file CSV menggunakan **UTF-8 BOM** (`\uFEFF`) dan formula-injection guard (prefix `'` untuk sel yang diawali `=`, `+`, `\t`, `\r`, atau `@`).

### Prinsip Urutan Kolom
> Kolom wajib **template pajak berada di posisi paling kiri secara berurutan**, sedangkan seluruh kolom tambahan sistem/rekonsiliasi ditambahkan **di sebelah kanan**.

### A. Biaya Promosi Perusahaan

1. **Kolom Template Pajak (1–10):**
   `Nomor` | `Identitas` | `Nama Penerima` | `Alamat` | `Tanggal` | `Bentuk & Jenis Biaya` | `Nilai` | `PPh Dipotong/Dipungut` | `Nomor Bupot` | `Keterangan`
2. **Kolom Tambahan Sistem di Kanan (Ekspor Massal):**
   `Kode Pengajuan` | `Judul Pengajuan` | `Status` | `Pengaju` | `No. Kas Merah` | `No. Voucher MDAX` | `No. Ref / BPH` | `Nomor Verifikasi Pajak`
3. **Kolom Tambahan di Kanan (Ekspor Single Pengajuan):**
   `Kode Pengajuan` | `No. Kas Merah` | `No. Voucher MDAX` | `No. Ref / BPH` | `Nomor Verifikasi Pajak`

### B. Biaya Entertainment

1. **Kolom Template Pajak (1–11):**
   `Nomor` | `Tanggal` | `Tempat` | `Alamat` | `Jenis` | `Nilai` | `Nama Relasi` | `Jabatan` | `Nama Perusahaan` | `Jenis Usaha` | `Catatan`
2. **Kolom Tambahan Sistem di Kanan (Ekspor Massal):**
   `Kode Pengajuan` | `Judul Pengajuan` | `Status` | `Pengaju` | `No. Kas Merah` | `No. Voucher MDAX` | `No. Ref / BPH` | `Nomor Verifikasi Pajak`
3. **Kolom Tambahan di Kanan (Ekspor Single Pengajuan):**
   `Kode Pengajuan` | `No. Kas Merah` | `No. Voucher MDAX` | `No. Ref / BPH` | `Nomor Verifikasi Pajak`

### C. Ekspor Ringkasan Pengajuan
`Kode` | `Judul` | `Kategori` | `Status` | `Pengaju` | `Tanggal Kegiatan` | `No. Kas Merah` | `No. Voucher MDAX` | `No. Ref / BPH` | `Nomor Verifikasi Pajak` | `Jumlah Baris Nominatif` | `Total Nilai (Rp)` | `Diajukan` | `Terverifikasi` | `Keterangan`

### D. Impor Massal CSV (`parseNominatifCsv`)
- Mendukung pemisah koma (`,`) dan titik koma (`;`).
- Mendeteksi otomatis apakah kolom pertama berupa `Nomor` / `No` / `No.` sehingga file template baru maupun file lama tanpa kolom `Nomor` tetap dapat diimpor.

---

## 9. Daftar Endpoint REST API (`server.ts`)

### Autentikasi & Meta
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/auth/login` | Publik | Login email & password, mengembalikan `{token, user}` |
| `GET` | `/api/auth/me` | Bearer | Mengembalikan profil pengguna aktif |
| `POST` | `/api/auth/logout` | Bearer | Menghapus sesi token aktif |
| `GET` | `/api/meta` | Bearer | Mengembalikan `promosiTypes`, `entertainmentTypes`, `departments`, `settings` |
| `GET` | `/api/dashboard` | Bearer | Statistik status, total nominal terverifikasi, antrean tindakan per peran (maks 5), feed aktivitas (maks 8) |

### Pengajuan & Workflow
| Method | Endpoint | Role / Auth | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/submissions` | Bearer | List terpaginasi (`q`, `status`, `category`, `dateFrom`, `dateTo`, `scope=all\|mine`, `page`, `limit` maks 50) |
| `GET` | `/api/submissions/export` | Bearer | Mengambil seluruh pengajuan sesuai filter untuk ekspor CSV |
| `GET` | `/api/submissions/:id` | Bearer | Detail pengajuan (menerima `id` atau `code`) |
| `POST` | `/api/submissions` | Bearer | Buat pengajuan baru (`submitImmediately` opsional) |
| `PUT` | `/api/submissions/:id` | Bearer | Edit pengajuan berstatus `draft` atau `perlu_revisi` |
| `DELETE` | `/api/submissions/:id` | Bearer | Hapus pengajuan berstatus `draft` |
| `POST` | `/api/submissions/:id/submit` | Bearer | Ajukan / ajukan ulang dari `draft` atau `perlu_revisi` ke `menunggu_validasi` |
| `POST` | `/api/submissions/:id/validate` | `pic`, `admin` | Validasi lampiran + input `voucherMdaxNo` & `refBphNo`; mendukung `approveAndIssue: true` dan `customVerificationNumber` |
| `POST` | `/api/submissions/:id/request-revision` | `pic`, `approver`, `admin` | Minta revisi dengan `note` wajib |
| `POST` | `/api/submissions/:id/reject` | `pic`, `approver`, `admin` | Tolak permanen dengan `reason` wajib |
| `POST` | `/api/submissions/:id/approve` | `pic`, `approver`, `admin` | Approve pengajuan; mendukung `issueNow: true` dan `customVerificationNumber` |
| `POST` | `/api/submissions/:id/issue-number` | `pic`, `approver`, `admin` | Terbitkan NVP (auto sesuai `nvpFormat` atau manual via `customVerificationNumber`) |
| `POST` | `/api/submissions/:id/void` | `pic`, `approver`, `admin` | Batalkan (Void) pengajuan `terverifikasi` dengan `reason` wajib (jika periode belum dikunci) |

### Administrasi (`requireAdmin`)
| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `GET` | `/api/admin/overview` | Mengambil seluruh pengguna, master data, dan pengaturan kepatuhan |
| `POST` | `/api/admin/users` | Tambah pengguna baru (password min 6 karakter) |
| `PUT` | `/api/admin/users/:id` | Ubah nama, departemen, peran, atau status aktif pengguna (tidak bisa menonaktifkan akun sendiri) |
| `POST` / `DELETE` | `/api/admin/promosi-types` (`/:name`) | Tambah / hapus jenis biaya promosi (min 1 tersisa) |
| `POST` / `DELETE` | `/api/admin/entertainment-types` (`/:name`) | Tambah / hapus jenis entertainment (min 1 tersisa) |
| `POST` / `DELETE` | `/api/admin/departments` (`/:name`) | Tambah / hapus departemen |
| `PUT` | `/api/admin/settings` | Perbarui `lockedBeforeDate`, `duplicateKeyGuard`, `strictTaxIdValidation`, `approvalThresholdAmount`, dan `nvpFormat` |

---

## 10. Kontrol Kepatuhan & Validasi Server

1. **Kunci Periode Pajak (`lockedBeforeDate`):** Memblokir pembuatan, perubahan, pengajuan ulang, maupun void untuk pengajuan dengan `activityDate <= lockedBeforeDate`.
2. **Deteksi Duplikat Key (`duplicateKeyGuard`):** Mencegah duplikasi `No. Kas Merah`, `No. Voucher MDAX`, dan `No. Ref / BPH` pada seluruh pengajuan aktif (kecuali `ditolak` & `dibatalkan`).
3. **Validasi NPWP/NIK (`strictTaxIdValidation`):** Memastikan kolom `Identitas` pada baris biaya promosi memiliki 15 atau 16 digit angka.
4. **Validasi Lampiran:** Format hanya `PDF`, `JPG`, `PNG` dengan ukuran maksimal **5 MB** per file; minimal satu `invoice` atau `surat` wajib ada saat mengajukan ke CTXD.
5. **Indikator Nilai Tinggi:** Pengajuan dengan `totalAmount >= approvalThresholdAmount` saat berstatus `menunggu_validasi` / `menunggu_approval` diberi sorotan peringatan pada halaman detail.

---

## 11. Ringkasan Halaman & Sistem Desain

### Halaman Utama
1. **Login (`LoginView.tsx`):** Split-screen dengan panel navy kiri (brand + 3 langkah alur verifikasi PIC CTXD) dan kartu login kanan + tombol pengisian cepat akun demo.
2. **Dashboard (`DashboardView.tsx`):** 6 kartu ringkasan status yang dapat diklik sebagai filter, antrean **Perlu tindakan Anda**, progress bar nominal terverifikasi (Promosi vs Entertainment), pencarian cepat key rekonsiliasi, dan feed aktivitas terbaru.
3. **Daftar Pengajuan (`SubmissionListView.tsx`):** Segmented switch (`Semua` / `Milik saya`), filter pencarian key/judul/pengaju, status, kategori, panel filter periode dengan preset (*Bulan ini* & *30 hari terakhir*), menu ekspor CSV (*Ringkasan*, *Promosi*, *Entertainment*), tabel 8 baris/halaman, dan pagination Prev/Next.
4. **Buat / Edit Pengajuan (`SubmissionFormView.tsx`):** Pilihan kategori biaya, data umum pengajuan, input daftar nominatif bentuk tabel ringkas (dropdown `Bentuk & Jenis Biaya` untuk promosi dan dropdown `Jenis` untuk entertainment), tombol unduh template & impor CSV, zona upload 3 jenis lampiran, dan sidebar **Kesiapan pengajuan**.
5. **Detail Pengajuan (`SubmissionDetailView.tsx`):** Banner cetak resmi PMK/SE (khusus `@media print`), stepper 6 tahap, detail data & tabel nominatif, tombol ekspor CSV satuan, preview lampiran, panel aksi PIC CTXD (termasuk tombol 1-klik **Validasi, Approve & Terbitkan NVP**, input opsional NVP manual, minta revisi, tolak permanen, void), tombol salin NVP, riwayat audit, dan blok tanda tangan cetak 2 kolom (`User / Pemohon` & `PIC CTXD`).
6. **Administrasi & Pengaturan (`AdminView.tsx`):** 3 tab segmented control:
   - *Pengguna & Akses* (tambah user, ubah peran, aktif/nonaktif)
   - *Master Data* (kelola jenis biaya promosi, jenis entertainment, dan departemen)
   - *Kepatuhan & Periode* (kunci periode, duplicate guard, validasi NPWP/NIK, ambang nilai tinggi, dan format NVP dengan pratinjau langsung)

### Token Visual
- **Palet Warna:**
  - Navy Utama: `#142038`
  - Crimson Aksen: `#C21833` (hover `#A6132A`, tint aktif nav `#FCEEEF` / teks `#B8142E`)
  - Latar Aplikasi: `#F6F7F9`, permukaan kartu `#FFFFFF` dengan border `slate-200`
  - Emerald status terverifikasi: Tailwind `emerald-600`–`emerald-800`
- **Tipografi:** `Plus Jakarta Sans` (UI utama) & `JetBrains Mono` (kode pengajuan, key rekonsiliasi, NVP) dengan kelas `.tabular-nums` untuk angka rata kanan.
- **Mode Cetak:** `@media print` menyembunyikan `<header>` dan elemen `.no-print`, memutihkan latar belakang, serta menampilkan kop resmi verifikasi PMK/SE dan blok tanda tangan 2 kolom.

---

## 12. Catatan Penyesuaian Tertunda

- Pesan referensi pengguna sebelumnya menyebut lampiran untuk *“INI NOMER VERIFIKASI”* dan *“INI TEMPLETE PROMOSI DAN ENTERTAIN”* yang belum disertakan. Saat lampiran contoh diterima, nilai default `nvpFormat` dan label/urutan kolom template di `src/lib/exportCsv.ts` dapat langsung disamakan persis dengan format dokumen tersebut.
- Penyimpanan saat ini berbasis file JSON lokal (`data/store.json`) dan sesi token berada di memori server (token reset saat server restart). Untuk kebutuhan produksi multi-pengguna jangka panjang, disarankan migrasi ke database persisten (misalnya Firestore atau PostgreSQL) dan autentikasi berbasis token/session persisten dengan password ter-hash.
