<?php

namespace App\Providers;

use App\Services\LoginLockoutService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // D-02: 5 percobaan per menit per kombinasi email dan alamat IP. Lapisan kedua di depan
        // kunci akun bertahap (LoginLockoutService); balasannya diseragamkan dengan LOGIN_LOCKED.
        RateLimiter::for('login', function (Request $request) {
            $key = strtolower(trim((string) $request->input('email'))).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $wait = (int) ($headers['Retry-After'] ?? 60);

                return response()->json([
                    'message' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.LoginLockoutService::waitText($wait).'.',
                    'code' => 'LOGIN_LOCKED',
                    'retry_after' => $wait,
                ], 429, $headers);
            });
        });

        // Daftar mandiri: 5 percobaan per menit per alamat IP (diperketat di paket keamanan).
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // CAPTCHA: cukup untuk menekan "Soal lain" berkali-kali, tidak cukup untuk menimbun soal.
        RateLimiter::for('captcha', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // OTP email: lapisan luar per akun (aturan jeda 60 detik dan 5 kali/jam ada di EmailOtpService).
        RateLimiter::for('email-otp', fn (Request $request) => Limit::perMinute(10)->by((string) $request->user()?->id));

        // 2FA: di atas batas 5 kode salah per tiket (TwoFactorService), cegah banjir tiket dari satu IP.
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(15)->by($request->ip()));
    }
}
