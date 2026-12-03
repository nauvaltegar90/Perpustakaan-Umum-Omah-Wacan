<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Cache;

/**
 * Kunci akun bertahap terhadap tebak-sandi (brute force).
 *
 * Yang dihitung: sandi salah untuk satu EMAIL, dari IP mana pun. Setiap kelipatan
 * 5 kali salah, email itu dikunci makin lama (1 → 5 → 15 → 30 menit). Selama
 * terkunci, login ditolak SEBELUM sandi diperiksa, jadi sandi yang benar pun
 * tidak bisa dipakai dan penyerang tidak tahu apakah tebakannya benar.
 *
 * Email yang tidak terdaftar diperlakukan sama, supaya pesan yang berbeda tidak
 * membocorkan email mana yang terdaftar.
 */
class LoginLockoutService
{
    public const ATTEMPTS_PER_STAGE = 5;

    /** Lama kunci (detik) setelah kelipatan ke-1, 2, 3, dan 4 dst. */
    private const STAGES = [60, 300, 900, 1800];

    /** Hitungan dilupakan setelah 1 jam tanpa sandi salah. */
    private const FORGET_AFTER = 3600;

    /** Tolak bila email ini sedang dikunci. */
    public function ensureNotLocked(string $email): void
    {
        $lockedUntil = $this->read($email)['locked_until'] ?? null;

        if ($lockedUntil && $lockedUntil > now()->getTimestamp()) {
            throw $this->locked($lockedUntil - now()->getTimestamp());
        }
    }

    /**
     * Catat satu sandi salah. Mengembalikan sisa percobaan sebelum dikunci;
     * melempar LOGIN_LOCKED bila percobaan ini membuat akun terkunci.
     */
    public function recordFailure(string $email): int
    {
        $data = $this->read($email);
        $count = ($data['count'] ?? 0) + 1;
        $now = now()->getTimestamp();

        $lockedUntil = null;
        if ($count % self::ATTEMPTS_PER_STAGE === 0) {
            $stage = min(intdiv($count, self::ATTEMPTS_PER_STAGE), count(self::STAGES)) - 1;
            $lockedUntil = $now + self::STAGES[$stage];
        }

        Cache::put($this->key($email), ['count' => $count, 'locked_until' => $lockedUntil],
            ($lockedUntil ?? $now) + self::FORGET_AFTER - $now);

        if ($lockedUntil) {
            throw $this->locked($lockedUntil - $now);
        }

        return self::ATTEMPTS_PER_STAGE - ($count % self::ATTEMPTS_PER_STAGE);
    }

    /** Sandi benar: hitungan kembali ke nol. */
    public function clear(string $email): void
    {
        Cache::forget($this->key($email));
    }

    public static function waitText(int $seconds): string
    {
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;

        return trim(($m ? "{$m} menit " : '').($s ? "{$s} detik" : ''));
    }

    public function locked(int $seconds): BusinessRuleException
    {
        $seconds = max(1, $seconds);

        return new BusinessRuleException(
            'LOGIN_LOCKED',
            'Terlalu banyak sandi salah. Akun dikunci sementara, coba lagi dalam '.self::waitText($seconds).'.',
            429,
            ['retry_after' => $seconds],
        );
    }

    private function read(string $email): array
    {
        return Cache::get($this->key($email), []);
    }

    private function key(string $email): string
    {
        return 'login-fail:'.hash('sha256', strtolower(trim($email)));
    }
}
