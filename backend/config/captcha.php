<?php

return [
    /*
     * CAPTCHA untuk /login dan /register. Dimatikan di phpunit.xml agar tes lain tidak
     * perlu menjawab; CaptchaTest dan RecaptchaTest menyalakannya sendiri.
     */
    'enabled' => (bool) env('CAPTCHA_ENABLED', true),

    /*
     * recaptcha: kotak centang Google reCAPTCHA v2 (butuh internet dan kunci di .env).
     * math: soal hitung bergambar buatan sendiri (cadangan untuk demo tanpa internet).
     */
    'driver' => env('CAPTCHA_DRIVER', 'recaptcha'),

    // Soal hitung: lama berlaku sebelum harus diganti (menit).
    'ttl_minutes' => 5,

    'recaptcha' => [
        'secret' => env('RECAPTCHA_SECRET_KEY'),
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
        // Token hanya diterima bila dicentang di situs ini. Tambahkan domain deploy, pisahkan koma.
        'hostnames' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('RECAPTCHA_HOSTNAMES', 'localhost,127.0.0.1')),
        ))),
        'timeout' => 5,
    ],
];
