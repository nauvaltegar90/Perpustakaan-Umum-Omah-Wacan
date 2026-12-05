#!/bin/sh
# Perintah start backend di Railway (dipanggil dari Dockerfile.railway).
# Urutan: cache konfigurasi -> migrasi -> (opsional) seeder -> server web.
set -e

php artisan config:cache
php artisan route:cache
php artisan migrate --force

# Seeder akun & buku contoh hanya saat RUN_SEED=true (deploy pertama).
# UserSeeder tidak bisa dijalankan dua kali, jadi setelah berhasil ubah RUN_SEED=false.
if [ "$RUN_SEED" = "true" ]; then
  php artisan db:seed --force || echo "Seeder dilewati: data contoh kemungkinan sudah ada."
fi

# Server bawaan PHP: cukup untuk coba-coba (melayani satu permintaan sekaligus).
exec php -S 0.0.0.0:"${PORT:-8000}" -t public public/index.php
