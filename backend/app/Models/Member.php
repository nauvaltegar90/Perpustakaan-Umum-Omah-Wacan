<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** Jenis kartu identitas yang diterima; nomornya tidak disimpan. */
    public const IDENTITY_TYPES = ['ktp', 'student_card', 'kia', 'other'];

    protected $fillable = [
        'user_id', 'member_number', 'phone', 'address', 'status',
        'identity_type', 'identity_verified_at', 'identity_verified_by',
    ];

    protected function casts(): array
    {
        return ['identity_verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function identityVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'identity_verified_by');
    }

    public function isIdentityVerified(): bool
    {
        return $this->identity_verified_at !== null;
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** BR-05: baris loan_items belum selesai pada transaksi reserved atau borrowed. */
    public function activeBookCount(): int
    {
        return LoanItem::query()
            ->whereNull('settled_at')
            ->whereHas('loan', fn (Builder $q) => $q
                ->where('member_id', $this->id)
                ->whereIn('status', Loan::STATUS_ACTIVE))
            ->count();
    }
}
