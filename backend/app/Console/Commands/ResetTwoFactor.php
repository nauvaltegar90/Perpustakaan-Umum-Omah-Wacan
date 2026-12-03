<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

/**
 * Darurat: admin kehilangan HP dan semua kode cadangan. 2FA dimatikan dan semua
 * sesinya dihapus; saat login berikutnya admin diminta mengaktifkan 2FA lagi.
 */
class ResetTwoFactor extends Command
{
    protected $signature = 'two-factor:reset {email : Email akun admin}';

    protected $description = 'Matikan 2FA sebuah akun admin agar bisa diaktifkan ulang saat login berikutnya';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('Akun dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }
        if (! $user->hasTwoFactorEnabled()) {
            $this->warn("2FA {$user->email} memang belum aktif. Tidak ada yang diubah.");

            return self::SUCCESS;
        }
        if (! $this->confirm("Matikan 2FA {$user->email} dan keluarkan dari semua sesi?", true)) {
            return self::FAILURE;
        }

        $twoFactor->reset($user);
        $this->info("2FA {$user->email} dimatikan. Saat login berikutnya, admin diminta memindai QR baru.");

        return self::SUCCESS;
    }
}
