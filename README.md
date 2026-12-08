# ⛺ Pack & Pitch — Sistem Informasi Persewaan Alat Camping & Outdoor

![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Railway_Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)

**Pack & Pitch** adalah aplikasi web sistem informasi persewaan alat camping dan perlengkapan *outdoor* berbasis **Laravel 11 (MVC)** yang dirancang untuk mendigitalisasi seluruh operasional basecamp penyewaan — mulai dari penelusuran katalog satuan & paket sewa lengkap, validasi ketersediaan stok *real-time* per rentang tanggal, persetujuan Staff dengan batas waktu pembayaran otomatis (10/20 menit), verifikasi bukti transfer anti-penipuan dengan kode unik 3 digit, **Kartu Pengambilan dan Pengembalian Alat Camping berbasis QR Code**, inspeksi pengembalian & denda kerusakan/keterlambatan, penilaian kinerja Staff oleh Admin, hingga analitik statistik penyewaan interaktif.

---

## 📋 Daftar Isi

1. [Deliverables & Informasi Akses Proyek](#-deliverables--informasi-akses-proyek)
2. [Identitas Pengembang & Pembagian Jobdesk](#-identitas-pengembang--pembagian-jobdesk)
3. [Timeline Pembuatan Proyek](#-timeline-pembuatan-proyek)
4. [Ringkasan Commit History](#-ringkasan-commit-history)
5. [Fitur Utama per Role (RBAC)](#-fitur-utama-per-role-rbac)
6. [Alur Kerja Aplikasi (End-to-End Workflow)](#-alur-kerja-aplikasi-end-to-end-workflow)
7. [Aturan Bisnis & Mekanisme Utama](#%EF%B8%8F-aturan-bisnis--mekanisme-utama)
8. [Skema & Relasi Database (ERD)](#-skema--relasi-database-erd)
9. [Daftar Route & Halaman Utama](#-daftar-route--halaman-utama)
10. [Struktur Direktori & Tech Stack](#-struktur-direktori--tech-stack)
11. [Keamanan Aplikasi & Pengujian Otomatis](#-keamanan-aplikasi--pengujian-otomatis)
12. [Panduan Instalasi Lokal](#-panduan-instalasi-lokal)
13. [Panduan Deployment Produksi (Railway)](#-panduan-deployment-produksi-railway)

---

## 🎯 Deliverables & Informasi Akses Proyek

| Kriteria Deliverables | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | **Pack & Pitch** — Persewaan Alat Camping & Outdoor |
| **URL Web Live** | `https://<domain-railway-anda>.up.railway.app` *(sesuaikan dengan URL domain aktif dari Railway)* |
| **Repository Git** | [https://github.com/Rawsleyyy/rental-camp](https://github.com/Rawsleyyy/rental-camp) |
| **Branch yang Dinilai** | `main` |
| **Dokumentasi Lengkap** | `README.md` (dokumen ini) & [`RAILWAY_DEPLOY.md`](RAILWAY_DEPLOY.md) |
| **Deadline Pengumpulan** | 8 Desember 2026 23:59 WIB |

### 🔐 Akun Demo (Wajib — Tersedia Otomatis via Seeder)

| Role | Email | Password | Akses Utama |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@demo.test` | `Admin#2026` | Dashboard Admin, Master Alat, Master Artikel, Manajemen Akun, Penilaian Staff, Transaksi Sewa, Laporan Kerusakan, Log Aktivitas |
| **Staff** | `staff@demo.test` | `Staff#2026` | Dashboard Staff (+ Hasil Penilaian Admin), Scan QR Basecamp, Manajemen Transaksi & ACC, Status Pengembalian, Konfirmasi Pembatalan, Data Alat & Artikel |
| **User** | `user@demo.test` | `User#2026` | Eksplor Katalog & Paket, Keranjang Sewa, Checkout, Pembayaran + Countdown, Profil & Riwayat Sewa, Kartu Pengambilan & Pengembalian QR |

---

## 👨‍💻 Identitas Pengembang & Pembagian Jobdesk

Proyek ini dikembangkan secara mandiri (**Solo Project**) dari tahap perancangan hingga deployment produksi.

- **Nama Lengkap:** Narendra Lintang Saputra
- **GitHub:** [@Rawsleyyy](https://github.com/Rawsleyyy)
- **Peran:** Fullstack Web Developer (Solo)

### Rincian Pembagian Jobdesk

| No | Bidang / Peran | Penanggung Jawab | Ruang Lingkup Pekerjaan |
| :---: | :--- | :--- | :--- |
| 1 | **System Analyst & Database Designer** | Narendra Lintang Saputra | Merancang arsitektur MVC Laravel, *Entity Relationship Diagram* (11 tabel domain), alur status booking, formula *date-overlap stock validation*, kebijakan pembatalan, dan mekanisme denda/penilaian staff. |
| 2 | **Backend Developer** | Narendra Lintang Saputra | Membuat seluruh Migration, Model & Relasi Eloquent, Seeder, Middleware RBAC (`RoleMiddleware`), Service (`StockService`, `BookingExpirationService`, `QrCodeService`, `ActivityLogger`), serta seluruh Controller untuk Publik, User, Staff, dan Admin. |
| 3 | **Frontend & UI/UX Designer** | Narendra Lintang Saputra | Merancang antarmuka responsif bertema *daylight outdoor* (**Pack & Pitch**) dengan Tailwind CSS, Alpine.js, font `Outfit` + `Inter`, animasi scroll AOS, modal detail isi paket, live countdown pembayaran, *show/hide password*, dan grafik interaktif Chart.js. |
| 4 | **Quality Assurance (QA) & Testing** | Narendra Lintang Saputra | Menulis dan menjalankan rangkaian *automated feature & unit testing* PHPUnit (`44 test case`, `499 assertions`), melakukan regresi alur transaksi *end-to-end*, dan memperbaiki bug data/UI berdasarkan hasil evaluasi. |
| 5 | **DevOps & Deployment Engineer** | Narendra Lintang Saputra | Menyiapkan multi-stage `Dockerfile` (PHP 8.4 Apache + Node 20 Vite), `railway.json`, konfigurasi Apache/PHP, script booting otomatis `railway-start.sh`, proxy/HTTPS production, sinkronisasi aset gambar, dan deployment MySQL di Railway. |
| 6 | **Technical Writer (Dokumentasi)** | Narendra Lintang Saputra | Menyusun dokumentasi lengkap sistem (`README.md`) serta panduan deployment produksi (`RAILWAY_DEPLOY.md`). |

---

## 📅 Timeline Pembuatan Proyek

| Fase | Tanggal | Kegiatan & Pencapaian Utama | Status |
| :--- | :--- | :--- | :---: |
| **Fase 1 — Inisialisasi & Fondasi** | 23 Nov 2026 | Setup proyek Laravel 11 + Breeze, konfigurasi MySQL, pembuatan skema migrasi awal, model Eloquent, seeder akun demo (Admin/Staff/User), kategori, alat, dan artikel. | ✅ Selesai |
| **Fase 2 — Fitur Inti Persewaan & Staff** | 24 – 25 Nov 2026 | Implementasi katalog publik, keranjang sewa, validasi stok *real-time* berbasis *date-overlap*, alur checkout, upload bukti bayar kode unik 3 digit, QR Code SVG, dashboard Staff/Admin, scan QR basecamp, checklist serah terima, dan grafik statistik Chart.js. | ✅ Selesai |
| **Fase 3 — Redesign UI/UX & Rebranding** | 26 – 28 Nov 2026 | Penggantian foto produk katalog & gambar hero pegunungan, redesain menyeluruh ke tema *daylight* (`meadow`, `earth`, `skyblock`, `canvas`), tipografi `Outfit` + `Inter`, pembuatan logo & favicon baru, serta rebranding penuh ke **Pack & Pitch**. | ✅ Selesai |
| **Fase 4 — Revisi & Penyempurnaan Bisnis** | 29 Nov – 3 Des 2026 | Implementasi 11 revisi utama: timer batas bayar 10/20 menit + pembatalan otomatis, larangan batal saat sudah masuk proses sewa, judul *Kartu Pengambilan dan Pengembalian Alat Camping*, animasi scroll homepage, perbaikan bug transaksi *stuck* belum bayar, penghapusan Master Kategori Admin, penambahan fitur **Penilaian Staff**, pencegahan *looping* reject pembatalan, upgrade inspeksi pengembalian barang rusak/hilang per item + `Tandai Lunas`, rincian detail isi paket + modal, dan perbaikan background login *full-bleed*. | ✅ Selesai |
| **Fase 5 — Penyempurnaan UX & Keamanan** | 4 – 6 Des 2026 | Penambahan tombol *Show/Hide Password* di seluruh form autentikasi & ubah password, penghapusan kotak isi otomatis akun demo pada halaman login, serta proteksi anti *human error* agar Staff tidak dapat membatalkan transaksi yang masih dalam tenggat waktu bayar. | ✅ Selesai |
| **Fase 6 — Persiapan Hosting Railway** | 6 Des 2026 | Pembuatan multi-stage `Dockerfile` (PHP 8.4 + Apache + Vite), `railway.json`, `scripts/railway-start.sh`, `trustProxies` + `URL::forceScheme('https')`, fallback variabel MySQL Railway, tracking aset gambar bawaan (`resources/seed-assets/`), dan penyelarasan `composer.json`/`composer.lock` PHP 8.4. | ✅ Selesai |
| **Fase 7 — Verifikasi & Finalisasi Dokumentasi** | 7 – 8 Des 2026 | Verifikasi seluruh 44 automated tests (`499 assertions`), build aset produksi Vite, dan penyusunan dokumentasi akhir lengkap di `README.md`. | ✅ Selesai |

---

## 📜 Ringkasan Commit History

Branch yang dinilai: **`main`**

| Commit | Tanggal | Author | Deskripsi Perubahan |
| :--- | :--- | :--- | :--- |
| `01cc22e` | 2026-11-23 | Rawsleyyy | Initial commit proyek sistem persewaan alat camping |
| `24cf5c1` / `82a81bd` | 2026-11-23 | Rawsleyyy | Dokumentasi awal proyek (`README.md`) |
| `fc147d4` | 2026-11-25 | Rawsleyyy | Update fitur inti rental, verifikasi pembayaran, QR, dan workflow Staff/Admin |
| `3113212` | 2026-11-26 | Rawsleyyy | Sinkronisasi dependensi frontend (`package-lock.json`) |
| `f79354a` / `86d887b` | 2026-11-28 | Rawsleyyy | Redesign tampilan UI/UX daylight, aset katalog, logo, favicon, dan rebranding **Pack & Pitch** |
| `b496be8` | 2026-12-03 | Rawsleyyy | Implementasi 11 revisi utama (timer bayar otomatis, penilaian staff, perbaikan pengembalian rusak, detail paket, dll.) |
| `96b2b84` | 2026-12-06 | Rawsleyyy | Fitur show/hide password, hapus autofill login, dan proteksi tombol batal Staff |
| `791962b` | 2026-12-06 | Rawsleyyy | Persiapan deploy produksi Railway (`Dockerfile`, `railway.json`, `railway-start.sh`, `seed-assets`, HTTPS proxy) |
| `0c39d65` | 2026-12-06 | Rawsleyyy | Penyelarasan versi PHP 8.4 pada `composer.json` dan `composer.lock` |

---

## ✨ Fitur Utama per Role (RBAC)

Akses seluruh route dilindungi oleh autentikasi **Laravel Breeze** dan middleware **`RoleMiddleware`** (`role:user`, `role:staff,admin`, `role:admin`). Akun **Admin** dan **Staff** secara ketat diblokir dari aksi menyewa (`/cart`, `/checkout`, `/sewa/*`) agar pemisahan tugas tetap bersih.

### 🌐 1. Pengunjung (Publik — Tanpa Login)
- **Beranda Interaktif (`/`):** Hero panorama *daylight*, animasi scroll (AOS), alat camping unggulan, paket sewa lengkap dengan checklist isi paket + modal **Detail Isi Paket**, panduan 4 langkah reservasi, dan artikel terbaru.
- **Katalog Lengkap (`/katalog`):** Pencarian nama/deskripsi alat, filter kategori, filter tipe (`Semua` / `Alat Satuan` / `Paket Sewa`), stok *real-time*, dan modal rincian isi paket.
- **Artikel & Panduan (`/artikel`, `/artikel/{slug}`):** Artikel edukasi pendakian dan tips memilih perlengkapan camping.
- **Cek Booking & Kartu QR (`/cek-booking`):** Verifikasi status reservasi dengan kode booking + email/telepon. Jika status `confirmed` atau `ongoing`, menampilkan **Kartu Pengambilan dan Pengembalian Alat Camping** lengkap dengan **QR Code SVG**, checklist serah terima, dan tombol cetak.
- **Statistik Penyewaan Publik (`/statistik`):** Visualisasi grafik **Chart.js** berbasis data MySQL langsung (tren penyewaan 6 bulan terakhir, perbandingan status booking & pembatalan, serta tingkat pemakaian stok alat).

### 🎒 2. User (Penyewa — `role:user`)
- **Keranjang Sewa (`/cart`):** Tambah alat/paket, ubah kuantitas sesuai stok, lihat rincian isi paket, dan hapus item.
- **Checkout & Cek Stok Real-Time (`/checkout`):** Validasi AJAX ketersediaan stok per rentang tanggal (`start_date` s.d. `end_date`) dengan *database row locking* (`lockForUpdate`) untuk mencegah *race condition* / *double booking*.
- **Pembayaran 2 Tahap + Live Countdown (`/profile?tab=rentals`):** Menampilkan nominal total + **3 digit kode unik**, pilihan metode **Transfer Bank** / **QRIS**, *countdown* batas waktu pembayaran (10 atau 20 menit), dan unggah bukti transfer (JPG/PNG maks. 2MB).
- **Profil & Pusat Aktivitas (`/profile`):** Edit data pribadi, unggah avatar, ubah password (dengan *show/hide password*), pantau riwayat sewa, akses Kartu Pengambilan & Pengembalian QR, lihat rincian laporan kerusakan/denda, dan ajukan pembatalan (khusus status pra-sewa).

### 📋 3. Staff (Operasional Basecamp — `role:staff,admin`)
- **Dashboard Monitoring (`/staff/dashboard`):** Metrik *real-time* pesanan baru (`pending`), verifikasi pembayaran (`waiting_verification`), alat sedang disewa (`ongoing`), peringatan merah keterlambatan (*Overdue*), serta panel **Hasil Penilaian Staff dari Admin**.
- **Scan QR Basecamp (`/staff/scan`):** Pencarian cepat / pemindaian kode QR penyewa untuk langsung membuka halaman pemrosesan transaksi.
- **Manajemen Transaksi (`/staff/bookings`):**
  - ACC pengajuan `pending` (memilih batas waktu bayar **10 menit** atau **20 menit** + generate kode unik 3 digit) atau Tolak dengan alasan wajib.
  - Verifikasi bukti transfer (`Valid` &rarr; `confirmed`, atau `Tolak Bukti` &rarr; kembali ke `approved` dengan batas upload ulang 20 menit).
  - **Checklist Serah Terima Alat** per item (wajib centang semua item + catatan kondisi) sebelum status menjadi `ongoing`.
  - **Inspeksi Pengembalian Per Item:** Penghitungan denda keterlambatan otomatis, pencatatan kondisi per item (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`), catatan kerusakan wajib jika bermasalah, pengurangan stok otomatis untuk `rusak_berat`/`hilang`, pencatatan denda lunas di tempat, serta tombol **Tandai Lunas** untuk denda belum dibayar.
- **Laporan Status Pengembalian (`/staff/returns`):** Daftar alat yang masih beredar beserta estimasi denda *overdue* harian dan riwayat pengembalian selesai.
- **Konfirmasi Pembatalan (`/staff/cancellations`):** Memproses dan mengonfirmasi pengajuan pembatalan penyewa beserta catatan/refund (tanpa opsi *reject* untuk mencegah *looping*).
- **Manajemen Alat & Artikel (`/staff/items`, `/staff/articles`):** CRUD perlengkapan satuan, paket sewa (termasuk input **Rincian Isi Paket**), dan artikel edukasi.

### 🛡️ 4. Admin (Manajemen & Audit — `role:admin`)
- **Dashboard Ringkasan (`/admin/dashboard`):** Metrik stok tersedia, antrean persetujuan, penyewaan aktif, laporan kerusakan, dan pintasan ke **Penilaian Staff**.
- **Penilaian Kinerja Staff (`/admin/staff-evaluations`):** Memberikan evaluasi berkala kepada tim Staff berdasarkan 3 kriteria (Kedisiplinan, Pelayanan Penyewa, Ketelitian Cek Alat — skala 1–5), kalkulasi otomatis rata-rata & predikat (`Sangat Baik` / `Baik` / `Cukup` / `Perlu Peningkatan`), catatan evaluasi, serta riwayat penilaian yang langsung muncul di dashboard Staff.
- **Manajemen Akun (`/admin/users`):** Membuat dan menghapus akun User/Staff dengan proteksi *single primary admin* (tidak bisa membuat admin tambahan lewat UI maupun menghapus akun admin utama).
- **Master Alat & Master Artikel (`/admin/items`, `/admin/articles`):** Pengelolaan penuh inventaris satuan/paket dan konten artikel *(menu Master Kategori ditiadakan agar navigasi Admin lebih ringkas dan fokus)*.
- **Audit Transaksi, Kerusakan, & Log Aktivitas (`/admin/bookings`, `/admin/damage-reports`, `/admin/activity-logs`):** Monitoring seluruh transaksi sewa, pelunasan denda kerusakan (**Tandai Lunas**), dan jejak audit seluruh aksi penting Staff/Admin.

---

## 🔄 Alur Kerja Aplikasi (End-to-End Workflow)

### 1. Flowchart Siklus Transaksi Penyewaan

```mermaid
flowchart TD
    A["User Pilih Alat / Paket di Katalog"] --> B["Tambah ke Keranjang & Pilih Tanggal Sewa"]
    B --> C{"Cek Stok Date-Overlap (StockService)"}
    C -- "Stok Tidak Cukup" --> B
    C -- "Stok Tersedia" --> D["Checkout Berhasil (Status: pending)"]

    D --> E{"Review Staff"}
    E -- "Tolak + Alasan" --> F["Status: rejected (Stok Dilepas)"]
    E -- "ACC + Pilih Timer 10/20 Menit + Kode Unik" --> G["Status: approved (Menunggu Transfer)"]

    G --> H{"Apakah User Membayar Sebelum Batas Waktu?"}
    H -- "Lewat Batas Waktu (Auto-Cancel)" --> I["Status: cancelled (Stok Otomatis Dilepas)"]
    H -- "User Ajukan Batal (Pra-Sewa)" --> J["Staff Konfirmasi Pembatalan -> cancelled"]
    H -- "User Upload Bukti Bayar" --> K["Status: waiting_verification"]

    K --> L{"Verifikasi Bukti oleh Staff"}
    L -- "Bukti Tidak Valid + Alasan" --> G
    L -- "Pembayaran Valid" --> M["Status: confirmed (Kartu Ambil & Kembali + QR Aktif)"]

    M --> N["Penyewa Datang ke Basecamp & Scan QR"]
    N --> O["Staff Verifikasi Checklist Serah Terima -> Status: ongoing"]
    O --> P["Penyewa Mengembalikan Alat (Scan Kartu QR)"]
    P --> Q["Staff Inspeksi Per Item + Hitung Denda Telat & Rusak"]
    Q --> R["Status: returned (Laporan Kerusakan & Stok Diperbarui)"]
```

### 2. Ringkasan Transisi Status Booking

```text
[Checkout] ──► pending ──(Tolak)──► rejected
                  │
           (ACC + Timer 10/20m)
                  ▼
               approved ──(Waktu Habis / Batal Pra-Sewa)──► cancelled
                 ▲   │
  (Bukti Ditolak)│   │(Upload Bukti Bayar)
                 │   ▼
          waiting_verification
                     │
              (Bukti Valid)
                     ▼
                 confirmed  [Kartu Pengambilan & Pengembalian + QR Aktif]
                     │
         (Checklist Serah Terima)
                     ▼
                  ongoing
                     │
     (Inspeksi Kembali + Cek Denda)
                     ▼
                 returned
```

---

## ⚙️ Aturan Bisnis & Mekanisme Utama

1. **Validasi Stok Real-Time Berbasis Date-Overlap (`StockService`):**
   - Status yang menahan stok: `pending`, `approved`, `waiting_verification`, `confirmed`, dan `ongoing`.
   - Rumus stok tersedia pada rentang `[start_date, end_date]`:
     $$\text{Stok Tersedia} = \max\Big(0,\; \text{total\_stock} - \sum \text{quantity dari booking aktif yang tanggalnya saling beririsan}\Big)$$
   - Transaksi `cancelled`, `rejected`, dan `returned` tidak menahan stok sehingga unit langsung tersedia kembali.

2. **Batas Waktu Pembayaran 10/20 Menit & Auto-Cancel (`BookingExpirationService`):**
   - Saat Staff menyetujui booking (`ACC`), Staff memilih batas pembayaran **10 menit** atau **20 menit** (`payment_deadline_at`).
   - Jika melewati tenggat waktu tanpa unggah bukti bayar, sistem membatalkan transaksi secara otomatis (`status = cancelled`) baik saat halaman diakses maupun melalui scheduler `php artisan bookings:cancel-expired`.
   - Untuk menghindari *human error*, Staff **tidak dapat membatalkan secara manual** transaksi `approved` selama batas waktu pembayaran penyewa masih berlangsung.

3. **Kebijakan Pembatalan Tanpa Looping:**
   - Penyewa hanya dapat mengajukan pembatalan pada tahap **pra-sewa** (`pending` dan `approved`). Setelah bukti pembayaran dikirim (`waiting_verification`), lunas (`confirmed`), atau sedang dipakai (`ongoing`), opsi pembatalan tidak tersedia.
   - Setiap booking hanya boleh memiliki maksimal 1 pengajuan pembatalan, dan **Staff tidak memiliki opsi tolak (reject)** pada pembatalan user agar tidak terjadi *infinite loop* antara penyewa dan Staff.

4. **Mekanisme Pengembalian & Denda Kerusakan/Keterlambatan:**
   - **Denda Keterlambatan:** Jika `returned_at > end_date`, dihitung otomatis sebesar $\text{Tarif Rata-Rata Harian} \times \text{Jumlah Hari Terlambat}$.
   - **Inspeksi Per Item:** Setiap item pada transaksi diperiksa terpisah (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`). Jika kondisi bukan `baik`, Staff wajib mengisi keterangan kerusakan; jika `baik`, denda kerusakan otomatis dipaksa `Rp 0`.
   - **Penyesuaian Stok & Pelunasan:** Untuk kondisi `rusak_berat` atau `hilang`, sistem otomatis mengurangi `items.total_stock` sesuai jumlah unit bermasalah. Laporan tercatat di `damage_reports` dan status pembayarannya dapat diubah menjadi **Lunas** oleh Staff maupun Admin.

---

## 🗄️ Skema & Relasi Database (ERD)

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : "membuat"
    USERS ||--o{ BOOKINGS : "menyerahkan (handover_staff_id)"
    USERS ||--o{ CARTS : "memiliki"
    USERS ||--o{ ARTICLES : "menulis"
    USERS ||--o{ CANCELLATIONS : "mengajukan"
    USERS ||--o{ ACTIVITY_LOGS : "mencatat"
    USERS ||--o{ STAFF_EVALUATIONS : "dinilai (staff_id)"
    USERS ||--o{ STAFF_EVALUATIONS : "menilai (admin_id)"

    CATEGORIES ||--o{ ITEMS : "mengelompokkan"
    ITEMS ||--o{ CARTS : "dipilih"
    ITEMS ||--o{ BOOKING_ITEMS : "disewa"
    ITEMS ||--o{ DAMAGE_REPORTS : "dilaporkan"

    BOOKINGS ||--o{ BOOKING_ITEMS : "memiliki"
    BOOKINGS ||--o{ CANCELLATIONS : "memiliki"
    BOOKINGS ||--o{ DAMAGE_REPORTS : "memiliki"
```

### Daftar Tabel Domain

| No | Nama Tabel | Fungsi & Kolom Kunci |
| :---: | :--- | :--- |
| 1 | `users` | Data akun (`name`, `email`, `password`, `role` [admin/staff/user], `phone`, `address`, `avatar`). |
| 2 | `categories` | Klasifikasi alat & paket (`name`, `slug`). |
| 3 | `items` | Katalog alat satuan & paket sewa (`category_id`, `name`, `slug`, `description`, `package_contents`, `is_package`, `total_stock`, `daily_rate`, `image_path`). |
| 4 | `articles` | Artikel & panduan camping (`user_id`, `title`, `slug`, `content`, `image_path`). |
| 5 | `carts` | Keranjang belanja sementara per user (`user_id`, `item_id`, `quantity`). |
| 6 | `bookings` | Transaksi penyewaan lengkap (`booking_code`, `user_id`, `handover_staff_id`, `start_date`, `end_date`, `total_days`, `total_price`, `unique_code`, `payment_deadline_at`, `payment_method`, `payment_sender_name`, `payment_proof`, `paid_at`, `picked_up_at`, `returned_at`, `return_condition`, `is_late`, `late_days`, `late_fee`, `damage_fee`, `status`, `rejection_reason`, `payment_rejection_reason`). |
| 7 | `booking_items` | Detail alat dalam tiap booking & checklist serah terima (`booking_id`, `item_id`, `quantity`, `price_at_booking`, `is_handover_checked`, `handover_notes`, `handover_checked_at`). |
| 8 | `cancellations` | Pengajuan pembatalan sewa (`booking_id`, `user_id`, `reason`, `status`, `refund_amount`, `admin_notes`). |
| 9 | `damage_reports` | Laporan kerusakan/kehilangan pasca pengembalian (`booking_id`, `item_id`, `condition`, `damaged_quantity`, `stock_deducted`, `description`, `penalty_fee`, `is_paid`, `paid_at`). |
| 10 | `staff_evaluations` | Penilaian kinerja Staff oleh Admin (`staff_id`, `admin_id`, `period`, `discipline_score`, `service_score`, `accuracy_score`, `overall_rating`, `notes`). |
| 11 | `activity_logs` | Audit trail tindakan Staff dan Admin (`user_id`, `action`, `description`). |

*(Tabel pendukung bawaan Laravel: `sessions`, `cache`, `jobs`, `migrations`, `password_reset_tokens`.)*

---

## 🗺️ Daftar Route & Halaman Utama

| Akses | Method & Path | Deskripsi |
| :--- | :--- | :--- |
| **Publik** | `GET /` | Beranda Pack & Pitch (Hero, Alat Pilihan, Paket Sewa + Modal Detail, Panduan, Artikel) |
| **Publik** | `GET /katalog` | Katalog lengkap dengan filter pencarian, kategori, & tipe satuan/paket |
| **Publik** | `GET /artikel`, `GET /artikel/{slug}` | Daftar & detail artikel panduan camping |
| **Publik** | `GET / POST /cek-booking` | Cek status & Kartu Pengambilan dan Pengembalian Alat Camping (QR Code SVG) |
| **Publik** | `GET /statistik` | Grafik statistik penyewaan (Chart.js) |
| **User** | `GET /cart`, `POST /cart`, `PATCH / DELETE /cart/{cart}` | Manajemen keranjang sewa |
| **User** | `GET /checkout`, `GET /checkout/check-stock`, `POST /checkout` | Checkout & cek stok real-time AJAX |
| **User** | `GET /profile` | Pusat profil, riwayat sewa, pembayaran countdown, dan pembatalan |
| **User** | `POST /bookings/{booking}/pay`, `POST /bookings/{booking}/cancel` | Upload bukti pembayaran & pengajuan pembatalan pra-sewa |
| **Staff & Admin** | `GET /staff/dashboard` | Dashboard operasional Staff + Hasil Penilaian dari Admin |
| **Staff & Admin** | `GET / POST /staff/scan` | Pemindai QR Code basecamp |
| **Staff & Admin** | `GET /staff/bookings`, `GET /staff/bookings/{booking}` | Daftar transaksi (tab status) & detail pemrosesan |
| **Staff & Admin** | `POST /staff/bookings/{booking}/{approve,reject,verify-payment,reject-payment,checkout,return,cancel-unpaid}` | Aksi siklus hidup transaksi |
| **Staff & Admin** | `POST /staff/damage-reports/{damageReport}/pay` | Tandai denda kerusakan lunas |
| **Staff & Admin** | `GET /staff/returns`, `GET /staff/cancellations` | Laporan pengembalian overdue & konfirmasi pembatalan |
| **Staff & Admin** | `RESOURCE /staff/items`, `/staff/articles` | CRUD data alat/paket & artikel |
| **Admin Only** | `GET /admin/dashboard` | Dashboard utama Admin |
| **Admin Only** | `GET / POST / DELETE /admin/staff-evaluations` | Input, lihat, dan hapus penilaian kinerja Staff |
| **Admin Only** | `GET / POST / DELETE /admin/users` | Manajemen akun User & Staff (dengan proteksi admin tunggal) |
| **Admin Only** | `RESOURCE /admin/items`, `/admin/articles` | Master alat/paket & artikel |
| **Admin Only** | `GET /admin/bookings`, `/admin/damage-reports`, `/admin/activity-logs` | Audit transaksi, laporan kerusakan (+ Tandai Lunas), & log aktivitas |
| **Healthcheck** | `GET /up` | Endpoint healthcheck bawaan Laravel 11 untuk Railway |

---

## 🛠️ Struktur Direktori & Tech Stack

### Tech Stack
- **Backend:** Laravel 11.x, PHP 8.4
- **Autentikasi:** Laravel Breeze (Session + Bcrypt)
- **Frontend:** Blade Templates, Tailwind CSS 3, Alpine.js 3, Vite 5, AOS (Animate On Scroll)
- **QR Code & Chart:** `simplesoftwareio/simple-qrcode` (SVG) & Chart.js
- **Database:** MySQL 8 (Produksi & Lokal), SQLite In-Memory (Automated Testing)
- **Container & Cloud:** Docker (`php:8.4-apache` + `node:20-alpine`), Railway

### Struktur Direktori Ringkas
```text
rental-camp/
├── app/
│   ├── Http/Controllers/      # Public, Cart, Checkout, Profile, UserBooking, Admin/*, Staff/*
│   ├── Http/Middleware/       # RoleMiddleware
│   ├── Models/                # User, Category, Item, Article, Cart, Booking, BookingItem,
│   │                          # Cancellation, DamageReport, StaffEvaluation, ActivityLog
│   ├── Providers/             # AppServiceProvider (HTTPS production enforcement)
│   └── Services/              # StockService, BookingExpirationService, QrCodeService, ActivityLogger
├── database/
│   ├── migrations/            # 22 file migrasi terstruktur
│   └── seeders/               # DatabaseSeeder, UserSeeder, CategorySeeder, ItemSeeder
├── docker/                    # apache.conf, php.ini (untuk container Railway)
├── public/                    # favicon.ico, favicon.png, images/logo.png, build/
├── resources/
│   ├── css/ & js/             # Tailwind & Alpine entrypoints
│   ├── seed-assets/           # Gambar hero & 9 foto produk katalog yang ter-track di Git
│   └── views/                 # Layouts, komponen (password-input, brand-mark), publik, auth,
│                              # profile, cart, checkout, admin/*, staff/*
├── routes/                    # web.php, auth.php, console.php
├── scripts/                   # railway-start.sh (boot script otomatis)
├── tests/Feature/             # Automated tests (44 tests, 499 assertions)
├── Dockerfile                 # Multi-stage Docker build (PHP 8.4 + Node 20)
├── railway.json               # Konfigurasi builder & healthcheck Railway
└── RAILWAY_DEPLOY.md          # Panduan deploy langkah demi langkah ke Railway
```

---

## 🔒 Keamanan Aplikasi & Pengujian Otomatis

### Aspek Keamanan
- **Password Hashing:** Bcrypt (`BCRYPT_ROUNDS=12`) melalui Laravel Auth.
- **Role-Based Access Control:** Middleware `role` memblokir akses ilegal (HTTP `403 Forbidden`) serta mencegah registrasi publik melakukan *role tampering* menjadi `admin`/`staff`.
- **Proteksi CSRF & XSS:** Token `@csrf` pada seluruh form mutasi dan escaping otomatis Blade `{{ ... }}`.
- **Anti Double-Booking:** `DB::transaction` + `lockForUpdate()` saat checkout.
- **Production Proxy & HTTPS:** `trustProxies(at: '*')` dan `URL::forceScheme('https')` di produksi.
- **Single Admin Protection:** Akun Admin utama tidak dapat dihapus atau diduplikasi melalui form manajemen akun.

### Pengujian Otomatis (PHPUnit)
Seluruh alur bisnis inti telah diuji menggunakan PHPUnit (`phpunit.xml` dengan SQLite `:memory:`):

| Test Suite | Cakupan Pengujian |
| :--- | :--- |
| `AccountAndRentalAccessTest` | Pembatasan akses sewa hanya untuk `role:user`, proteksi *role tampering* saat register, manajemen akun Admin & proteksi single admin |
| `UserRentalFlowTest` | Halaman publik, redirect guest, cek stok *date-overlap* AJAX & checkout ketat, upload bukti bayar, Kartu Pengambilan & Pengembalian QR, pembatasan batal, update profil + avatar |
| `StaffWorkflowTest` | Akses role Staff/Admin, siklus end-to-end booking (ACC, kode unik, verifikasi/tolak bukti, scan QR, checklist serah terima, pengembalian telat & denda), CRUD alat/artikel sinkron ke publik |
| `RevisionWorkflowTest` | Timer bayar 10/20 menit + auto-cancel transaksi kedaluwarsa & data lama, proteksi anti batal manual Staff sebelum tenggat, pembatalan tanpa *looping* reject, penghapusan Master Kategori, Penilaian Staff tampil di dashboard Staff, pengembalian rusak per item + pengurangan stok + `Tandai Lunas`, detail isi paket, animasi homepage, *show password*, dan background login |
| `Auth/*` & `ProfileTest` | Login, registrasi, verifikasi email, reset & konfirmasi password, pembaruan & hapus akun |

Jalankan seluruh pengujian:
```bash
php artisan test
```
Hasil verifikasi terakhir: **`44 passed (499 assertions)`**.

---

## 💻 Panduan Instalasi Lokal

### Prasyarat
- PHP **8.4+** (disarankan Laravel Herd atau PHP 8.4 CLI)
- Composer 2.x
- Node.js 20+ & NPM
- MySQL 8.x / MariaDB

### Langkah Instalasi

1. **Clone Repository**
   ```bash
   git clone https://github.com/Rawsleyyy/rental-camp.git
   cd rental-camp
   ```

2. **Install Dependensi Backend & Frontend**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database MySQL pada file `.env` (buat database bernama `rental_camp` terlebih dahulu).

4. **Migrasi, Seeder, & Sinkronisasi Gambar Katalog**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   *(Opsional pada clone baru: salin isi folder `resources/seed-assets/` ke `storage/app/public/` agar seluruh foto produk katalog dan header langsung muncul.)*

5. **Jalankan Server Lokal**
   - Menggunakan **Laravel Herd**: arahkan folder `rental-camp` di Herd lalu buka `http://rental-camp.test`.
   - Menggunakan **Artisan Server**:
     ```bash
     php artisan serve
     ```
     Lalu buka `http://127.0.0.1:8000`.

---

## 🚀 Panduan Deployment Produksi (Railway)

Proyek ini telah dilengkapi **Dockerfile (PHP 8.4 Apache + Node 20 Vite)** dan **`railway.json`** sehingga siap langsung di-deploy ke Railway:

1. Push repository ke GitHub (`main`).
2. Buat Project baru di [Railway](https://railway.app) &rarr; **Deploy from GitHub repo** (`rental-camp`).
3. Tambahkan service **MySQL** di project yang sama.
4. Pada **Service Settings &rarr; Build**, pastikan Builder menggunakan **Dockerfile** (`Dockerfile`).
5. Tambahkan variabel lingkungan produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`, `LOG_CHANNEL=stderr`, `DB_CONNECTION=mysql`, dan referensi variabel MySQL `${{MySQL.*}}`).
6. *(Disarankan)* Pasang **Railway Volume** pada mount path `/var/www/html/storage/app/public` agar file upload (bukti bayar & avatar) permanen.
7. Generate Domain publik pada **Settings &rarr; Networking**, perbarui `APP_URL`, lalu **Redeploy**.

Panduan rinci beserta daftar lengkap Environment Variables tersedia di file **[`RAILWAY_DEPLOY.md`](RAILWAY_DEPLOY.md)**.

---

## 📄 Lisensi

Proyek ini dikembangkan oleh **Narendra Lintang Saputra** untuk keperluan Tugas Akhir / UAS Pemrograman Web. Bebas dipelajari sebagai referensi dengan tetap mencantumkan kredit pembuatnya.
