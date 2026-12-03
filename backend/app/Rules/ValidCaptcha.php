<?php

namespace App\Rules;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCaptcha implements ValidationRule
{
    public function __construct(private mixed $captchaId, private ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $captcha = app(CaptchaService::class);
        $result = $captcha->check($this->captchaId, $value, $this->ip);

        if ($result === true) {
            return;
        }

        if ($result === null) {
            $fail('Verifikasi CAPTCHA sedang tidak bisa dihubungi. Periksa koneksi internet, lalu coba lagi.');
        } elseif ($captcha->driver() === CaptchaService::DRIVER_RECAPTCHA) {
            $fail('Verifikasi "Saya bukan robot" gagal atau kedaluwarsa. Centang lagi kotaknya.');
        } else {
            $fail('Jawaban CAPTCHA salah atau soalnya sudah kedaluwarsa. Jawab soal yang baru.');
        }
    }
}
