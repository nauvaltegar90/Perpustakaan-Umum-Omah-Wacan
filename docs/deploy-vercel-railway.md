# Deploy coba-coba: frontend di Vercel, backend di Railway

Panduan ini untuk **uji coba gratis**, bukan untuk dipakai perpustakaan sungguhan.
Semua nilai rahasia (APP_KEY, secret reCAPTCHA, site key) diisi sendiri oleh pemilik
proyek di dasbor Railway/Vercel, **tidak pernah** ditulis ke repositori.

## Batasan yang perlu diketahui

| Batasan | Akibat | Jalan keluar saat coba-coba |
|---|---|---|
| Railway Trial: kredit US$5 sekali, 30 hari, RAM maks. 1 GB. Setelah itu paket Free US$1/bulan. | Web bisa berhenti saat kredit habis. | Aktifkan App Sleeping; hapus project bila sudah selesai mencoba. |
| SMTP keluar (port 465/587) diblokir di Trial, Free, dan Hobby. | Email OTP lewat Gmail tidak terkirim. | `MAIL_MAILER=log`: kode OTP dibaca di **Railway → Logs**. |
| Disk container sementara. | Sampul buku yang diunggah hilang setiap deploy ulang. | Biarkan saja, atau pasang Railway Volume di `/app/storage/app`. |
| Scheduler tidak ikut jalan. | Pesanan lewat batas ambil tidak hangus otomatis. | Opsional: service kedua dengan start command `php artisan schedule:work`. |
| Server bawaan PHP (`php -S`). | Melayani satu permintaan sekaligus. | Cukup untuk beberapa penguji. |

## File yang dipakai

| File | Fungsi |
|---|---|
| `backend/Dockerfile.railway` | Image produksi: salin kode, `composer install --no-dev`, start lewat skrip di bawah. `backend/Dockerfile` biasa tetap untuk Docker lokal. |
| `backend/scripts/railway-start.sh` | `config:cache`, `route:cache`, `migrate --force`, seeder bila `RUN_SEED=true`, lalu server di port `$PORT`. |
| `backend/bootstrap/app.php` | Membaca `TRUSTED_PROXIES` agar `url()` (alamat sampul buku) memakai `https` dan IP pengguna asli terbaca di belakang proxy Railway. Kosong = tidak aktif (lokal tidak berubah). |
| `frontend/vercel.json` | Semua rute diarahkan ke `index.html` agar `/panel/books` dan sejenisnya tidak 404 saat di-refresh. |

## Langkah 0 — Siapkan di laptop

1. Commit dan push keempat file di atas ke GitHub (dilakukan sendiri oleh pemilik proyek).
2. Buat APP_KEY baru khusus Railway (jangan memakai kunci lokal):

   ```bash
   docker compose exec backend php artisan key:generate --show
   ```

   Simpan hasilnya (`base64:...`) untuk Langkah 2.

## Langkah 1 — Railway: project dan database

1. Masuk ke <https://railway.com> dengan akun GitHub.
2. **New Project → Deploy from GitHub repo** → pilih `Perpustakaan-Umum-Omah-Wacan`.
   Deploy pertama boleh gagal; pengaturannya belum diisi.
3. Di project yang sama: **New → Database → MySQL**. Railway membuat variabel
   `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`.

## Langkah 2 — Railway: service backend

Buka service dari repo GitHub tadi.

**Settings**
- **Root Directory**: `backend`
- **Healthcheck Path**: `/up` (opsional)
- **Networking → Generate Domain** → salin alamatnya, contoh `omah-wacan-production.up.railway.app`.

**Variables** (pakai *Raw Editor*, lalu tempel dan lengkapi):

```env
RAILWAY_DOCKERFILE_PATH=Dockerfile.railway

APP_NAME="Omah Wacan"
APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=https://DOMAIN-RAILWAY
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta
LOG_CHANNEL=stderr
LOG_LEVEL=info
TRUSTED_PROXIES=*

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@omahwacan.test
MAIL_FROM_NAME="Omah Wacan"

CORS_ALLOWED_ORIGINS=https://DOMAIN-VERCEL
CAPTCHA_ENABLED=true
CAPTCHA_DRIVER=recaptcha
RECAPTCHA_SECRET_KEY=
RECAPTCHA_HOSTNAMES=DOMAIN-VERCEL

RUN_SEED=true
```

Catatan:
- `${{MySQL.…}}` ditulis apa adanya; Railway mengisinya dari service MySQL.
  Bila nama service database bukan `MySQL`, sesuaikan.
- `DOMAIN-VERCEL` belum ada sebelum Langkah 3; isi sementara, perbarui sesudahnya.
  `RECAPTCHA_HOSTNAMES` tanpa `https://`, `CORS_ALLOWED_ORIGINS` dengan `https://`
  dan tanpa garis miring di akhir.
- Bila reCAPTCHA belum siap, sementara pakai `CAPTCHA_DRIVER=math` (soal hitung).

Klik **Deploy**. Di **Deploy Logs** harus terlihat migrasi berjalan, lalu server
mendengarkan di port dari Railway. Cek di browser: `https://DOMAIN-RAILWAY/up`
harus menampilkan halaman status hijau.

Setelah deploy pertama berhasil: ubah **`RUN_SEED=false`** (UserSeeder gagal bila
dijalankan dua kali).

**Hemat kredit (opsional):** Settings → *Serverless / App Sleeping* aktif.

## Langkah 3 — Vercel: frontend

1. Masuk ke <https://vercel.com> dengan akun GitHub.
2. **Add New → Project** → pilih repo yang sama.
3. **Root Directory**: `frontend` (framework terdeteksi Vite; build `npm run build`, output `dist`).
4. **Environment Variables**:

   ```env
   VITE_API_URL=https://DOMAIN-RAILWAY/api
   VITE_RECAPTCHA_SITE_KEY=
   ```

5. **Deploy**, lalu salin domainnya, contoh `omah-wacan.vercel.app`.

Variabel `VITE_*` ditanam saat build. Bila diubah, lakukan **Redeploy** di Vercel.

## Langkah 4 — Hubungkan

1. Railway → Variables: isi `CORS_ALLOWED_ORIGINS=https://DOMAIN-VERCEL` dan
   `RECAPTCHA_HOSTNAMES=DOMAIN-VERCEL`. Railway otomatis deploy ulang.
2. Google reCAPTCHA admin (<https://www.google.com/recaptcha/admin>) → situs Omah Wacan →
   tambahkan `DOMAIN-VERCEL` ke daftar domain.

## Langkah 5 — Uji

| Uji | Yang diharapkan |
|---|---|
| Buka `https://DOMAIN-VERCEL` | Beranda dan katalog tampil dengan buku contoh. |
| Refresh di `/catalog` atau `/login` | Tidak 404. |
| Login `admin@omahwacan.test` / `password123` | Diminta aktivasi 2FA (scan QR dengan aplikasi authenticator). |
| Daftar akun baru | Muncul halaman verifikasi email. Kode OTP dibaca di Railway → Logs (cari subjek "... adalah kode verifikasi Omah Wacan"). |
| Petugas `librarian@omahwacan.test` / `password123` | Panel petugas tampil. |

Akun contoh memakai kata sandi umum. Untuk uji coba yang dibuka orang lain,
segera ganti kata sandinya lewat halaman Akun.

## Bila ada masalah

| Gejala | Penyebab umum |
|---|---|
| Frontend: "Network Error" / galat CORS di konsol | `CORS_ALLOWED_ORIGINS` tidak sama persis dengan domain Vercel (cek `https://`, tanpa `/` di akhir). |
| Semua login gagal "verifikasi CAPTCHA" | Domain Vercel belum ditambahkan di admin reCAPTCHA, `RECAPTCHA_HOSTNAMES` salah, atau secret/site key tertukar. |
| Deploy log: `SQLSTATE[HY000] [2002]` | Variabel `DB_*` belum merujuk service MySQL, atau MySQL belum siap (deploy ulang). |
| Galat 500 tanpa detail | Lihat Deploy Logs (`LOG_CHANNEL=stderr`). Jangan menyalakan `APP_DEBUG=true` di alamat publik. |
| Gambar sampul tidak tampil | `TRUSTED_PROXIES=*` belum diisi (alamat jadi `http://`), atau sampul hilang karena deploy ulang. |
| 404 saat refresh di Vercel | `frontend/vercel.json` belum ikut ter-push. |
