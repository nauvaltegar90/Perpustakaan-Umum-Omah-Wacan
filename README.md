# Omah Wacan — Sistem Informasi Perpustakaan Umum

Aplikasi pemesanan dan peminjaman buku untuk perpustakaan umum. Anggota memesan buku dari katalog,
petugas menyerahkan dan menerima pengembalian per buku, dan denda dihitung otomatis.

- **Front-end**: Vue 3 + Vite + Pinia + Vue Router + Axios (folder `frontend/`)
- **Back-end**: Laravel 13 (PHP 8.3) + Sanctum, REST API (folder `backend/`)
- **Database**: MySQL 8.4 (pengembangan), MariaDB (hosting)

## Prasyarat

WSL 2 (Ubuntu), Docker, Git, `jq`. Simpan proyek di dalam sistem berkas WSL
(`~/Perpustakaan-Umum-Omah-Wacan`), bukan di `/mnt/c`.

## Menjalankan back-end (Docker)

```bash
cp .env.example .env
docker compose up -d
docker compose exec backend composer setup        # install, .env, key, migrate:fresh --seed
docker compose exec backend php artisan db:seed --class=DemoSeeder   # data demo (opsional)
```

API berjalan di <http://localhost:8000/api>. Database di port 3307 pada komputer.

Perintah sehari-hari:

```bash
docker compose exec backend ./vendor/bin/pest                  # semua tes
docker compose exec backend ./vendor/bin/pint                  # rapikan kode (wajib sebelum commit)
docker compose exec backend php artisan route:list --path=api  # daftar endpoint
docker compose exec backend php artisan reservations:expire    # kadaluarsakan pesanan manual
docker compose exec backend composer doctor                    # diagnosis bila ada yang tidak jalan
docker compose down                                            # matikan (data tetap di volume)
```

Scheduler (opsional, untuk memperagakan kadaluarsa otomatis tiap 15 menit):

```bash
docker compose --profile scheduler up -d scheduler
docker compose --profile scheduler stop scheduler
```

## Tanpa Docker

Butuh PHP 8.3, Composer 2, dan MySQL. Atur `DB_HOST` di `backend/.env`, lalu:

```bash
cd backend
composer setup
composer doctor
php artisan serve
```

## Front-end

```bash
cd frontend
npm ci
npm run dev
```

Permintaan `/api` diteruskan ke `http://localhost:8000` lewat proxy Vite. Versi Node mengikuti `.nvmrc`.

## Akun contoh

Hanya untuk pengembangan. Kata sandi semua akun: `password123`.

| Peran | Email | Nama |
|---|---|---|
| admin | admin@omahwacan.test | Admin Omah Wacan |
| librarian | librarian@omahwacan.test | Sinta Petugas |
| member | budi@omahwacan.test | Budi Santoso |
| member | sari@omahwacan.test | Sari Wulandari |
| member | dewi@omahwacan.test | Dewi Lestari |

## Dokumentasi

| Berkas | Isi |
|---|---|
| `docs/api-endpoints.md` | Daftar endpoint dan status integrasi untuk front-end |
| `docs/postman-collection.json` | Koleksi Postman seluruh endpoint |
| `docs/erd.md` | ERD (Mermaid) |
| `docs/omah-wacan.sql` | Struktur dan data contoh, untuk dipulihkan di database kosong |
| `docs/demo-script.md` | Skenario latihan demo |
| `docs/catatan-penyimpangan.md` | Hal yang berbeda atau tidak dirinci di Modul |

## Cara kerja tim

- Cabang: `be/<fitur>`, `fe/<fitur>`, atau `docs/<nama>`. Masuk ke `main` hanya lewat pull request setelah CI hijau.
- Pesan commit berbahasa Indonesia dengan awalan jenis, misalnya `feat(be): tambah endpoint serahkan buku`.
- Perubahan kontrak API mengikuti prosedur di Modul 18.2.
- Pemilik kode: `backend/` oleh @nauvaltegar90, `frontend/` oleh @silviaaprilita (lihat `.github/CODEOWNERS`).
