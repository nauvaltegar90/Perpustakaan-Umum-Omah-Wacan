<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Dua jenis CAPTCHA, dipilih lewat config('captcha.driver'):
 *
 * - recaptcha: Google reCAPTCHA v2 "Saya bukan robot". Browser mengirim token hasil
 *   centang; server menanyakan keabsahannya ke Google (siteverify) dengan secret key.
 * - math: soal hitung yang digambar sebagai garis (SVG <path>), bukan teks. Jawaban
 *   hanya disimpan di server (cache), berlaku sebentar, dan sekali pakai.
 */
class CaptchaService
{
    public const DRIVER_RECAPTCHA = 'recaptcha';

    public const DRIVER_MATH = 'math';

    public function driver(): string
    {
        return config('captcha.driver') === self::DRIVER_MATH ? self::DRIVER_MATH : self::DRIVER_RECAPTCHA;
    }

    /**
     * Apa yang harus ditampilkan browser. reCAPTCHA tidak butuh soal dari server;
     * site key dibaca frontend dari VITE_RECAPTCHA_SITE_KEY.
     */
    public function challenge(): array
    {
        return $this->driver() === self::DRIVER_MATH
            ? ['driver' => self::DRIVER_MATH, ...$this->generate()]
            : ['driver' => self::DRIVER_RECAPTCHA];
    }

    /**
     * true = lolos, false = ditolak, null = layanan Google tidak bisa dihubungi.
     * Bila Google tidak terjangkau, permintaan tetap ditolak (gagal tertutup).
     */
    public function check(mixed $captchaId, mixed $answer, ?string $ip = null): ?bool
    {
        return $this->driver() === self::DRIVER_MATH
            ? $this->verify($captchaId, $answer)
            : $this->verifyRecaptcha($answer, $ip);
    }

    private function verifyRecaptcha(mixed $token, ?string $ip): ?bool
    {
        $secret = config('captcha.recaptcha.secret');

        if (blank($secret)) {
            Log::error('RECAPTCHA_SECRET_KEY belum diisi di .env.');

            return null;
        }
        if (! is_string($token) || $token === '' || strlen($token) > 4000) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('captcha.recaptcha.timeout', 5))
                ->post(config('captcha.recaptcha.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('reCAPTCHA tidak bisa dihubungi: '.$e->getMessage());

            return null;
        }

        if (! $response->ok()) {
            Log::warning('reCAPTCHA membalas HTTP '.$response->status());

            return null;
        }

        if ($response->json('success') !== true) {
            return false;
        }

        // Token hasil centang di situs lain tidak diterima.
        $hostnames = config('captcha.recaptcha.hostnames', []);

        return $hostnames === [] || in_array($response->json('hostname'), $hostnames, true);
    }

    /**
     * Bentuk tiap karakter sebagai coretan di kotak 10 x 16.
     *
     * @var array<string, string>
     */
    private const GLYPHS = [
        '0' => 'M5 1 Q10 1 10 8 Q10 15 5 15 Q0 15 0 8 Q0 1 5 1 Z',
        '1' => 'M2 4 L6 1 L6 15 M2 15 L10 15',
        '2' => 'M0 4 Q1 1 5 1 Q10 1 9 6 Q8 9 0 15 L10 15',
        '3' => 'M0 2 Q5 0 9 3 Q10 7 4 8 Q10 9 9 13 Q5 16 0 14',
        '4' => 'M7 15 L7 1 L0 11 L10 11',
        '5' => 'M9 1 L1 1 L0 7 Q5 5 9 8 Q10 13 5 15 Q2 15 0 13',
        '6' => 'M8 1 Q2 2 0 9 Q0 15 5 15 Q10 15 10 10 Q9 6 5 6 Q1 6 0 10',
        '7' => 'M0 1 L10 1 L3 15',
        '8' => 'M5 8 Q0 7 1 4 Q2 1 5 1 Q8 1 9 4 Q10 7 5 8 Q0 9 0 12 Q1 15 5 15 Q9 15 10 12 Q10 9 5 8',
        '9' => 'M10 6 Q9 1 5 1 Q0 1 0 5 Q1 9 5 9 Q9 9 10 6 Q10 13 2 15',
        '+' => 'M1 8 L9 8 M5 4 L5 12',
        '-' => 'M1 8 L9 8',
        '=' => 'M1 6 L9 6 M1 10 L9 10',
        '?' => 'M1 4 Q2 1 5 1 Q9 1 9 4 Q9 7 5 8 L5 11 M5 14 L5 15',
    ];

    private const INKS = ['#1a4434', '#245b45', '#5b3d1f', '#2e3b36'];

    private const WIDTH = 220;

    private const HEIGHT = 64;

    /** @return array{captcha_id: string, image: string, expires_in: int} */
    public function generate(): array
    {
        if (random_int(0, 1) === 0) {
            $a = random_int(1, 20);
            $b = random_int(1, 9);
            [$text, $answer] = ["{$a}+{$b}=?", $a + $b];
        } else {
            $a = random_int(10, 30);
            $b = random_int(1, 9);
            [$text, $answer] = ["{$a}-{$b}=?", $a - $b];
        }

        $id = (string) Str::uuid();
        $ttl = (int) config('captcha.ttl_minutes', 5);
        Cache::put($this->key($id), (string) $answer, now()->addMinutes($ttl));

        return [
            'captcha_id' => $id,
            'image' => 'data:image/svg+xml;base64,'.base64_encode($this->draw($text)),
            'expires_in' => $ttl * 60,
        ];
    }

    /** Benar atau salah, soal langsung dihapus: satu soal untuk satu percobaan. */
    public function verify(mixed $id, mixed $answer): bool
    {
        if (! is_string($id) || ! Str::isUuid($id) || ! is_scalar($answer)) {
            return false;
        }

        $expected = Cache::pull($this->key($id));
        $given = preg_replace('/\s+/', '', (string) $answer);

        return is_string($expected) && $given !== '' && hash_equals($expected, $given);
    }

    private function key(string $id): string
    {
        return 'captcha:'.$id;
    }

    private function draw(string $text): string
    {
        $w = self::WIDTH;
        $h = self::HEIGHT;
        $parts = [];

        // Coretan latar yang samar.
        for ($i = 0; $i < 5; $i++) {
            $parts[] = $this->curve('#c9bfa9', $this->float(0.8, 1.4));
        }

        $advance = 27;
        $x = ($w - strlen($text) * $advance) / 2 + 4;
        foreach (str_split($text) as $char) {
            $ink = self::INKS[array_rand(self::INKS)];
            $scale = $this->float(1.75, 2.15);
            $rotate = $this->float(-14, 14);
            $y = ($h - 16 * $scale) / 2 + $this->float(-4, 4);
            $stroke = $this->float(1.15, 1.45);
            $parts[] = sprintf(
                '<path d="%s" transform="translate(%.1f %.1f) rotate(%.1f %.1f %.1f) scale(%.2f)" fill="none" stroke="%s" stroke-width="%.2f" stroke-linecap="round" stroke-linejoin="round"/>',
                self::GLYPHS[$char],
                $x + $this->float(-2, 2),
                $y,
                $rotate,
                5 * $scale,
                8 * $scale,
                $scale,
                $ink,
                $stroke,
            );
            $x += $advance;
        }

        // Coretan berwarna tinta yang melintasi angka, menyulitkan pemisahan karakter.
        for ($i = 0; $i < 2; $i++) {
            $parts[] = $this->curve(self::INKS[array_rand(self::INKS)], $this->float(1.0, 1.6));
        }
        for ($i = 0; $i < 40; $i++) {
            $parts[] = sprintf(
                '<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s"/>',
                $this->float(0, $w),
                $this->float(0, $h),
                $this->float(0.5, 1.4),
                random_int(0, 2) ? '#b9ad94' : self::INKS[array_rand(self::INKS)],
            );
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" fill="#f4efe4"/>%s</svg>',
            $w,
            $h,
            $w,
            $h,
            implode('', $parts),
        );
    }

    private function curve(string $color, float $width): string
    {
        $h = self::HEIGHT;

        return sprintf(
            '<path d="M%.1f %.1f C%.1f %.1f %.1f %.1f %.1f %.1f" fill="none" stroke="%s" stroke-width="%.2f" stroke-linecap="round"/>',
            $this->float(-10, 30),
            $this->float(5, $h - 5),
            $this->float(50, 100),
            $this->float(-20, $h + 20),
            $this->float(120, 170),
            $this->float(-20, $h + 20),
            $this->float(190, self::WIDTH + 10),
            $this->float(5, $h - 5),
            $color,
            $width,
        );
    }

    private function float(float $min, float $max): float
    {
        return $min + (random_int(0, 10000) / 10000) * ($max - $min);
    }
}
