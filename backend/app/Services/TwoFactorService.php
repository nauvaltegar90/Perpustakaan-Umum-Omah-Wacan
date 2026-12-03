<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * 2FA berbasis TOTP (RFC 6238) untuk admin.
 *
 * Login admin terjadi dua tahap. Setelah sandi benar, AuthController tidak
 * memberi token, melainkan "tiket" sementara dari start(). Tiket itu ditukar
 * dengan token hanya setelah kode 6 digit dari aplikasi authenticator (atau
 * kode cadangan) benar. Admin yang belum mengaktifkan 2FA memakai tiket yang
 * sama untuk aktivasi (setup + confirmSetup) sebelum boleh masuk.
 *
 * Tidak ada layanan luar: kode dihitung dari kunci rahasia + jam, di HP dan
 * di server secara terpisah, lalu dicocokkan.
 */
class TwoFactorService
{
    public const MODE_CHALLENGE = 'challenge';

    public const MODE_SETUP = 'setup';

    public const ISSUER = 'Omah Wacan';

    private const TICKET_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RECOVERY_CODES = 8;

    // Toleransi selisih jam HP dan server: satu langkah (30 detik) sebelum/sesudah.
    private const WINDOW = 1;

    public function __construct(private Google2FA $google2fa) {}

    /** Tahap pertama selesai (sandi benar): buat tiket untuk tahap kedua. */
    public function start(User $user): array
    {
        $ticket = Str::random(64);

        Cache::put($this->key($ticket), ['user_id' => $user->id, 'attempts' => 0], now()->addMinutes(self::TICKET_MINUTES));

        return [
            'mode' => $user->hasTwoFactorEnabled() ? self::MODE_CHALLENGE : self::MODE_SETUP,
            'ticket' => $ticket,
            'expires_in' => self::TICKET_MINUTES * 60,
        ];
    }

    /**
     * Aktivasi langkah 1: kunci rahasia baru + QR untuk dipindai. Kunci disimpan
     * di tiket dulu, baru masuk ke akun setelah kode pertama terbukti cocok.
     */
    public function setup(string $ticket): array
    {
        [$user, $data] = $this->open($ticket);

        if ($user->hasTwoFactorEnabled()) {
            throw new BusinessRuleException('TWO_FACTOR_ALREADY_ENABLED', '2FA akun ini sudah aktif. Masukkan kode dari aplikasi authenticator.');
        }

        // Memanggil ulang (misalnya halaman dimuat ulang) memberi QR yang sama.
        // Di cache pun kunci disimpan terenkripsi.
        $data['secret'] ??= Crypt::encryptString($this->google2fa->generateSecretKey(32));
        $this->save($ticket, $data);
        $secret = Crypt::decryptString($data['secret']);

        $url = $this->google2fa->getQRCodeUrl(self::ISSUER, $user->email, $secret);

        return [
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($this->qrSvg($url)),
            // Untuk diketik manual bila kamera tidak bisa memindai.
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'account' => $user->email,
            'issuer' => self::ISSUER,
        ];
    }

    /** Aktivasi langkah 2: kode pertama benar → 2FA aktif dan kode cadangan dibuat. */
    public function confirmSetup(string $ticket, string $code): array
    {
        [$user, $data] = $this->open($ticket);

        if ($user->hasTwoFactorEnabled()) {
            throw new BusinessRuleException('TWO_FACTOR_ALREADY_ENABLED', '2FA akun ini sudah aktif. Masukkan kode dari aplikasi authenticator.');
        }
        if (empty($data['secret'])) {
            throw new BusinessRuleException('TWO_FACTOR_SETUP_MISSING', 'QR belum dibuat. Muat ulang langkah aktivasi.');
        }

        $secret = Crypt::decryptString($data['secret']);
        $step = $this->matchCode($secret, $code, 0);
        if ($step === null) {
            $this->failAttempt($ticket, $data);
        }

        $codes = $this->newRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $codes),
        ])->save();

        Cache::forget($this->key($ticket));

        return ['user' => $user, 'recovery_codes' => $codes];
    }

    /** Login tahap kedua: kode 6 digit atau salah satu kode cadangan. */
    public function verify(string $ticket, ?string $code, ?string $recoveryCode): array
    {
        [$user, $data] = $this->open($ticket);

        if (! $user->hasTwoFactorEnabled()) {
            throw new BusinessRuleException('TWO_FACTOR_NOT_ENABLED', '2FA belum diaktifkan. Selesaikan aktivasi dulu.');
        }

        if (filled($recoveryCode)) {
            $remaining = $this->useRecoveryCode($user, $recoveryCode);
            if ($remaining === null) {
                $this->failAttempt($ticket, $data, 'Kode cadangan salah atau sudah pernah dipakai.');
            }
        } else {
            // Hanya kode yang lebih baru dari kode terakhir yang diterima: kode yang sama tidak bisa dipakai ulang.
            $step = $this->matchCode($user->two_factor_secret, (string) $code, (int) $user->two_factor_last_step);
            if ($step === null) {
                $this->failAttempt($ticket, $data);
            }
            $user->forceFill(['two_factor_last_step' => $step])->save();
            $remaining = count($user->two_factor_recovery_codes ?? []);
        }

        Cache::forget($this->key($ticket));

        return ['user' => $user, 'recovery_codes_left' => $remaining];
    }

    /** Darurat (artisan two-factor:reset): matikan 2FA; login berikutnya meminta aktivasi ulang. */
    public function reset(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $user->tokens()->delete();
    }

    // ------------------------------------------------------------------ bantuan

    private function key(string $ticket): string
    {
        return '2fa-ticket:'.hash('sha256', $ticket);
    }

    /** @return array{0: User, 1: array} */
    private function open(string $ticket): array
    {
        $data = strlen($ticket) === 64 ? Cache::get($this->key($ticket)) : null;
        $user = $data ? User::find($data['user_id']) : null;

        if (! $user || ! $user->requiresTwoFactor()) {
            throw new BusinessRuleException(
                'TWO_FACTOR_TICKET_EXPIRED',
                'Waktu verifikasi sudah habis. Silakan masuk lagi dari awal.',
            );
        }

        return [$user, $data];
    }

    private function save(string $ticket, array $data): void
    {
        Cache::put($this->key($ticket), $data, now()->addMinutes(self::TICKET_MINUTES));
    }

    /** Kode salah: catat percobaan; setelah 5 kali tiket dibuang dan admin harus login ulang. */
    private function failAttempt(string $ticket, array $data, string $message = 'Kode salah. Periksa kode terbaru di aplikasi authenticator.'): never
    {
        $data['attempts']++;

        if ($data['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->key($ticket));

            throw new BusinessRuleException(
                'TWO_FACTOR_TOO_MANY_ATTEMPTS',
                'Terlalu banyak kode salah. Silakan masuk lagi dari awal.',
                429,
            );
        }

        $this->save($ticket, $data);

        throw new BusinessRuleException('TWO_FACTOR_CODE_INVALID', $message, 422, [
            'attempts_left' => self::MAX_ATTEMPTS - $data['attempts'],
        ]);
    }

    /** Langkah waktu kode bila cocok, atau null. */
    private function matchCode(string $secret, string $code, int $lastStep): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $step = $this->google2fa->verifyKeyNewer($secret, $code, $lastStep, self::WINDOW);

        return is_int($step) ? $step : null;
    }

    /** Sisa kode cadangan setelah dipakai, atau null bila tidak cocok. */
    private function useRecoveryCode(User $user, string $given): ?int
    {
        $given = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $given));
        $hashes = $user->two_factor_recovery_codes ?? [];

        foreach ($hashes as $i => $hash) {
            if (Hash::check($given, $hash)) {
                unset($hashes[$i]); // sekali pakai
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                return count($hashes);
            }
        }

        return null;
    }

    /** 8 kode seperti "K7QM-2XPA" (tanpa 0/O/1/I). Yang di-hash adalah versi tanpa strip. */
    private function newRecoveryCodes(): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codes = [];

        while (count($codes) < self::RECOVERY_CODES) {
            $raw = '';
            for ($i = 0; $i < 8; $i++) {
                $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $codes[$raw] = substr($raw, 0, 4).'-'.substr($raw, 4);
        }

        return array_values($codes);
    }

    private function qrSvg(string $url): string
    {
        $renderer = new ImageRenderer(new RendererStyle(240, 2), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($url);
    }
}
