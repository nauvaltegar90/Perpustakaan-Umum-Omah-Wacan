<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// composer doctor: diagnosis cepat untuk "jalan di laptopku, tidak jalan di laptopmu" (Modul 18.3).

$ok = true;
$check = function (string $label, bool $pass, string $hint = '') use (&$ok): void {
    echo ($pass ? '[ OK ]  ' : '[GAGAL]  ').$label.($pass ? '' : "  ->  {$hint}").PHP_EOL;
    $ok = $ok && $pass;
};

$root = dirname(__DIR__);

$check('PHP '.PHP_VERSION.' (butuh 8.3 atau lebih baru)', version_compare(PHP_VERSION, '8.3.0', '>='), 'pasang PHP 8.3 atau pakai Docker');

foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo'] as $extension) {
    $check("ekstensi {$extension}", extension_loaded($extension), 'aktifkan ekstensi ini di php.ini');
}

$check('folder vendor terpasang', is_file($root.'/vendor/autoload.php'), 'jalankan: composer install');
$check('berkas .env ada', is_file($root.'/.env'), 'jalankan: composer setup');

if (is_file($root.'/vendor/autoload.php') && is_file($root.'/.env')) {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $check('APP_KEY terisi', config('app.key') !== null && config('app.key') !== '', 'jalankan: php artisan key:generate');
    $check('zona waktu aplikasi Asia/Jakarta', config('app.timezone') === 'Asia/Jakarta', 'isi APP_TIMEZONE=Asia/Jakarta di .env');

    try {
        DB::connection()->getPdo();
        $check('koneksi database ('.config('database.connections.mysql.host').')', true);
    } catch (Throwable $e) {
        $check('koneksi database', false, 'cek DB_HOST (di Docker: db) dan kontainer db; '.$e->getMessage());
    }
}

exit($ok ? 0 : 1);
