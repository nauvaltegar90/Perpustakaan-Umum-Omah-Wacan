# Panduan Proyek: Sistem Informasi Perpustakaan Umum Omah Wacan

## Arsitektur & Stack
- **Back-end:** Laravel 11 REST API di folder `backend/` (berjalan di Docker port `8000`, database MySQL 8.4 di port `3307`).
- **Front-end:** Vue 3 (Composition API `<script setup>`) + Vite + Pinia + Vue Router + Bootstrap 5 di folder `frontend/` (port `5173`, proxy `/api` ke `http://localhost:8000`).
- **Dokumentasi Kontrak API:** `docs/api-endpoints.md` (sumber kebenaran seluruh endpoint dan status integrasi).

## Aturan Bisnis & Tampilan Ketat
1. Bahasa antarmuka pengguna **100% Bahasa Indonesia**. Pemetaan nilai enum Inggris dari API wajib melalui `frontend/src/utils/labels.js`.
2. Format tanggal wajib memakai `frontend/src/utils/formatDate.js` (zona waktu `Asia/Jakarta`), nominal Rupiah memakai `formatRupiah.js`.
3. Warna utama menggunakan variabel CSS di `frontend/src/assets/main.css` (`--ow-primary: #1F5C4A`, `--ow-bg: #FBF7EE`, `--ow-accent: #C9A227`, `--ow-danger: #B3392F`).
4. Pengunjung boleh mendaftar sendiri di `/daftar` (akun langsung aktif); petugas/admin tetap bisa mendaftarkan anggota di `/panel/members`. Anggota yang daftar sendiri belum terverifikasi: buku baru boleh diserahkan setelah petugas mencocokkan kartu identitas atas nama sendiri (KTP, kartu pelajar/NISN, KIA, atau paspor/SIM). Verifikasi cukup sekali; hanya jenis kartu yang dicatat, nomornya tidak disimpan.
5. Jangan ubah struktur API back-end maupun `docker-compose.yml` tanpa memperbarui `docs/api-endpoints.md`.

## Perintah Verifikasi (Wajib Lolos Sebelum Commit)
- Front-end lint & build: `cd frontend && npm run format && npm run lint && npm run build`
- Back-end test: `docker compose exec backend php artisan test`
- Git workflow: Jangan push langsung ke `main`; gunakan cabang fitur (saat ini `feat/frontend-omah-wacan`).

