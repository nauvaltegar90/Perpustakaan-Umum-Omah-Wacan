<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;

class CaptchaController extends Controller
{
    /**
     * Jenis CAPTCHA yang aktif. Untuk soal hitung, sekaligus soal barunya (gambar SVG + id);
     * jawabannya tidak pernah dikirim ke browser.
     */
    public function show(CaptchaService $captcha)
    {
        return response()
            ->json(['data' => $captcha->challenge()])
            ->header('Cache-Control', 'no-store');
    }
}
