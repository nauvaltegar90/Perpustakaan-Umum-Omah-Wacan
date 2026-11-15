# Omah Wacan — Sistem Informasi Perpustakaan Umum

Back-end: Laravel 13 (PHP 8.3) · Front-end: Vue 3 + Vite · Database: MySQL 8.4 (dev) / MariaDB (hosting)

## Menjalankan back-end (pengembangan)

    cp .env.example .env     # lalu isi sandi database
    docker compose up -d
    docker compose exec backend php artisan migrate:fresh --seed

API: http://localhost:8000/api — rujukan lengkap ada di Modul Rancangan dan SOP.
