<?php

namespace App\Http\Requests\Concerns;

use App\Rules\ValidCaptcha;
use App\Services\CaptchaService;

/**
 * Aturan CAPTCHA untuk formulir publik (login, daftar). Diperiksa saat validasi,
 * jadi sebelum email/kata sandi dicocokkan: bot tidak bisa menebak sandi tanpa
 * lolos CAPTCHA baru di setiap percobaan.
 *
 * captcha_answer berisi jawaban soal hitung (driver math) atau token reCAPTCHA
 * (driver recaptcha). captcha_id hanya dipakai soal hitung.
 */
trait RequiresCaptcha
{
    protected function captchaRules(): array
    {
        if (! config('captcha.enabled')) {
            return [];
        }

        $math = app(CaptchaService::class)->driver() === CaptchaService::DRIVER_MATH;

        return [
            ...($math ? ['captcha_id' => ['required', 'string', 'max:64']] : []),
            // Tanpa aturan 'string': jawaban angka dari Postman (11, bukan "11") tetap diterima.
            'captcha_answer' => [
                'bail',
                'required',
                new ValidCaptcha($this->input('captcha_id'), $this->ip()),
            ],
        ];
    }

    protected function captchaMessages(): array
    {
        $math = app(CaptchaService::class)->driver() === CaptchaService::DRIVER_MATH;

        return [
            'captcha_id.required' => 'Soal CAPTCHA belum dimuat. Tekan "Soal lain".',
            'captcha_answer.required' => $math
                ? 'Jawab soal CAPTCHA dulu.'
                : 'Centang kotak "Saya bukan robot" dulu.',
        ];
    }
}
