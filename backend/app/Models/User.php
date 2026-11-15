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

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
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
