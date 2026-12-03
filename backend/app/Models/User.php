<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_LIBRARIAN = 'librarian';

    public const ROLE_MEMBER = 'member';

    /** role sengaja tidak masuk $fillable: tidak pernah diisi dari input. */
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array', // berisi hash, bukan kode asli
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }

    /**
     * Akun yang dibuat tanpa menyebut email_verified_at (staf, seeder, anggota yang
     * didaftarkan petugas) dianggap terverifikasi. Hanya daftar mandiri yang mengisinya
     * null secara eksplisit lalu harus memasukkan OTP dari email.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! array_key_exists('email_verified_at', $user->getAttributes())) {
                $user->email_verified_at = now();
            }
        });
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** 2FA wajib untuk admin saja. */
    public function requiresTwoFactor(): bool
    {
        return $this->isAdmin();
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Kolom remember_token tidak ada (autentikasi memakai token Sanctum). */
    public function getRememberTokenName()
    {
        return '';
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function handedOverLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'handed_over_by');
    }

    public function receivedItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'received_by');
    }

    public function receivedFines(): HasMany
    {
        return $this->hasMany(Fine::class, 'received_by');
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_LIBRARIAN], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
