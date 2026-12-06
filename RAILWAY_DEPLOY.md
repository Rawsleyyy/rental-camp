# Panduan Hosting Pack & Pitch di Railway

Proyek **Pack & Pitch** sudah disiapkan dengan **Dockerfile (PHP 8.4 + Apache + Vite build)**, konfigurasi proxy/HTTPS otomatis, fallback variabel MySQL Railway, serta sinkronisasi gambar katalog bawaan agar proses deploy di Railway berjalan mulus.

---

## 1. Push Kode Terbaru ke GitHub

Pastikan seluruh perubahan (termasuk folder `resources/seed-assets/`, `Dockerfile`, `railway.json`, `docker/`, dan `scripts/`) sudah di-commit dan di-push ke branch utama GitHub Anda:

```bash
git add .
git commit -m "Prepare Pack & Pitch for Railway deployment"
git push origin main
```

---

## 2. Buat Project & Database MySQL di Railway

1. Buka [Railway Dashboard](https://railway.app) lalu klik **New Project**.
2. Pilih **Deploy from GitHub repo** dan pilih repository `rental-camp`.
3. Setelah service aplikasi dibuat, klik **+ Create** &rarr; **Database** &rarr; **Add MySQL** di project yang sama.

---

## 3. Atur Environment Variables di Service Laravel

Buka service aplikasi Laravel &rarr; tab **Variables** &rarr; tambahkan variabel berikut:

```env
APP_NAME="Pack & Pitch"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:ISI_DENGAN_HASIL_KEY_GENERATE
APP_TIMEZONE=Asia/Jakarta
APP_URL=https://NAMA-DOMAIN-RAILWAY-ANDA.up.railway.app

LOG_CHANNEL=stderr

DB_CONNECTION=mysql
MYSQL_URL=${{MySQL.MYSQL_URL}}
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
AUTO_SEED_IF_EMPTY=true
```

> **Cara membuat `APP_KEY` baru secara lokal:**
> Jalankan `php artisan key:generate --show` di terminal project Anda, lalu salin hasilnya (format `base64:...`) ke variabel `APP_KEY` di Railway.
>
> **Catatan nama service MySQL:** Jika nama service MySQL di Railway bukan `MySQL`, sesuaikan `${{MySQL.*}}` dengan nama service database Anda (Railway juga menyediakan autocomplete saat mengetik `${{`).

---

## 4. Pasang Railway Volume (Sangat Disarankan)

Container Railway bersifat ephemeral (file upload baru akan hilang saat redeploy jika tidak memakai Volume). Agar foto **bukti transfer** dan **avatar user** tetap tersimpan permanen:

1. Buka service Laravel &rarr; tab **Settings** &rarr; **Volumes** (atau klik kanan canvas &rarr; **Volume**).
2. Hubungkan ke service Laravel dengan **Mount Path**:
   ```text
   /var/www/html/storage/app/public
   ```
3. Saat container boot pertama kali, script [railway-start.sh](scripts/railway-start.sh) otomatis menyalin gambar hero dan katalog bawaan dari `resources/seed-assets/` ke volume jika belum ada, tanpa menimpa file upload pengguna.

---

## 5. Generate Domain & Redeploy

1. Buka service Laravel &rarr; tab **Settings** &rarr; **Networking** &rarr; klik **Generate Domain**.
2. Salin URL publik (mis. `https://pack-and-pitch.up.railway.app`) ke variabel `APP_URL`.
3. Klik **Deploy** / **Redeploy** jika mengubah `APP_URL`.

Saat container menyala, `scripts/railway-start.sh` otomatis menjalankan:
- Setup `PORT` Apache sesuai port Railway
- Sinkronisasi gambar katalog bawaan & `php artisan storage:link`
- `php artisan migrate --force`
- `php artisan db:seed --force` (hanya sekali jika tabel `users` masih kosong dan `AUTO_SEED_IF_EMPTY=true`)
- Cache konfigurasi, route, dan view Laravel (`config:cache`, `route:cache`, `view:cache`)

---

## 6. Akun Bawaan Setelah Auto-Seed

Jika database awal masih kosong, seeder membuat 3 akun demo berikut:
- **Admin**: `admin@demo.test` / `Admin#2026`
- **Staff**: `staff@demo.test` / `Staff#2026`
- **User**: `user@demo.test` / `User#2026`

Segera ubah password akun **Admin** dan **Staff** melalui menu profil setelah berhasil login di server produksi.

---

## 7. Scheduler Pembatalan Otomatis (Opsional)

Pembatalan otomatis booking melewati batas bayar (10/20 menit) sudah berjalan otomatis setiap kali halaman terkait, cek stok, atau cek booking diakses. Jika ingin menjalankan cron scheduler di background, Anda dapat menambah worker terpisah di Railway dengan Start Command:

```sh
php artisan schedule:work
```
