<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * OTP verifikasi email untuk anggota yang daftar mandiri.
 *
 * Kode 6 digit dibuat di server, hanya hash-nya yang disimpan (cache, 10 menit),
 * lalu dikirim lewat SMTP (Gmail). Pengiriman adalah satu-satunya bagian yang
 * memakai pihak ketiga; membuat dan mencocokkan kode dikerjakan di sini.
 */
class EmailOtpService
{
    public const CODE_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    public const MAX_SENDS_PER_HOUR = 5;

    /**
     * Buat kode baru (kode lama otomatis tidak berlaku) dan kirim ke email akun.
     * Mengembalikan jeda (detik) sebelum boleh kirim ulang.
     */
    public function send(User $user): int
    {
        if ($user->hasVerifiedEmail()) {
            throw new BusinessRuleException('EMAIL_ALREADY_VERIFIED', 'Email Anda sudah terverifikasi.', 409);
        }

        $now = now()->getTimestamp();
        $sends = array_values(array_filter(
            Cache::get($this->sendsKey($user), []),
            fn (int $t) => $t > $now - 3600,
        ));

        $last = end($sends) ?: 0;
        if ($last && $now - $last < self::RESEND_SECONDS) {
            throw $this->wait(self::RESEND_SECONDS - ($now - $last), 'Tunggu sebentar sebelum meminta kode baru.');
        }
        if (count($sends) >= self::MAX_SENDS_PER_HOUR) {
            throw $this->wait($sends[0] + 3600 - $now, 'Kode sudah diminta terlalu sering. Coba lagi nanti.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($user->email)->send(new EmailVerificationCode($user, $code, self::CODE_MINUTES));
        } catch (Throwable $e) {
            Log::error('Email OTP gagal dikirim: '.$e->getMessage());

            throw new BusinessRuleException(
                'EMAIL_SEND_FAILED',
                'Email kode verifikasi gagal dikirim. Coba kirim ulang beberapa saat lagi.',
                503,
            );
        }

        // Hanya dicatat setelah email benar-benar terkirim.
        $expiresAt = $now + self::CODE_MINUTES * 60;
        Cache::put($this->codeKey($user), [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => $expiresAt,
        ], $expiresAt - $now);

        $sends[] = $now;
        Cache::put($this->sendsKey($user), $sends, now()->addHour());

        return self::RESEND_SECONDS;
    }

    /** Kode benar → email terverifikasi. */
    public function verify(User $user, string $code): User
    {
        if ($user->hasVerifiedEmail()) {
            return $user;
        }

        $data = Cache::get($this->codeKey($user));
        $now = now()->getTimestamp();
        if (! $data || $data['expires_at'] <= $now) {
            throw new BusinessRuleException(
                'OTP_EXPIRED',
                'Kode sudah kedaluwarsa atau belum dikirim. Tekan "Kirim ulang kode".',
            );
        }
        if ($data['attempts'] >= self::MAX_ATTEMPTS) {
            throw new BusinessRuleException(
                'OTP_TOO_MANY_ATTEMPTS',
                'Terlalu banyak kode salah. Tekan "Kirim ulang kode" untuk mendapat kode baru.',
                429,
            );
        }

        $code = preg_replace('/\D/', '', $code);

        if (strlen($code) !== 6 || ! Hash::check($code, $data['hash'])) {
            $data['attempts']++;
            // Sisa masa berlaku tidak diperpanjang oleh percobaan salah.
            Cache::put($this->codeKey($user), $data, $data['expires_at'] - $now);

            $left = self::MAX_ATTEMPTS - $data['attempts'];

            throw new BusinessRuleException(
                $left > 0 ? 'OTP_INVALID' : 'OTP_TOO_MANY_ATTEMPTS',
                $left > 0
                    ? "Kode salah. Sisa {$left} percobaan."
                    : 'Terlalu banyak kode salah. Tekan "Kirim ulang kode" untuk mendapat kode baru.',
                $left > 0 ? 422 : 429,
                ['attempts_left' => $left],
            );
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        Cache::forget($this->codeKey($user));
        Cache::forget($this->sendsKey($user));

        return $user;
    }

    private function wait(int $seconds, string $message): BusinessRuleException
    {
        return new BusinessRuleException('OTP_RESEND_WAIT', $message, 429, ['retry_after' => max(1, $seconds)]);
    }

    private function codeKey(User $user): string
    {
        return 'email-otp:'.$user->id;
    }

    private function sendsKey(User $user): string
    {
        return 'email-otp-sends:'.$user->id;
    }
}
