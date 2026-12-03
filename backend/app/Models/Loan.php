<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Loan extends Model
{
    public const STATUS_RESERVED = 'reserved';

    public const STATUS_BORROWED = 'borrowed';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /** Status aktif (Modul 7.11). */
    public const STATUS_ACTIVE = [self::STATUS_RESERVED, self::STATUS_BORROWED];

    /** Relasi yang dimuat agar LoanResource tidak memicu query berulang. */
    public const WITH = [
        'member.user',
        'handedOverBy',
        'items.book',
        'items.receivedBy',
        'items.fines.receivedBy',
        'items.fines.loanItem',
    ];

    /** Huruf kode pengambilan: tanpa 0/O dan 1/I agar tidak tertukar saat disebutkan. */
    public const PICKUP_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const PICKUP_BY_CODE = 'code';

    public const PICKUP_BY_ACCOUNT = 'account';

    protected $fillable = [
        'member_id', 'handed_over_by', 'reserved_at', 'pickup_deadline',
        'borrowed_at', 'due_date', 'completed_at', 'status',
        'pickup_code', 'pickup_method',
    ];

    /** Kode hanya ditampilkan ke pemilik pesanan lewat LoanResource, tidak pernah lewat toArray(). */
    protected $hidden = ['pickup_code'];

    protected static function booted(): void
    {
        // Setiap pesanan baru (termasuk dari seeder dan tes) langsung mendapat kode.
        static::creating(function (Loan $loan) {
            if ($loan->status === self::STATUS_RESERVED && blank($loan->pickup_code)) {
                $loan->pickup_code = self::newPickupCode();
            }
        });
    }

    /** Contoh: OW-7K3P. 32^4 = 1.048.576 kemungkinan, berlaku hanya untuk satu pesanan. */
    public static function newPickupCode(): string
    {
        $code = '';
        for ($i = 0; $i < 4; $i++) {
            $code .= self::PICKUP_ALPHABET[random_int(0, strlen(self::PICKUP_ALPHABET) - 1)];
        }

        return 'OW-'.$code;
    }

    /** "ow 7k3p", "OW7K3P", dan "7k3p" semuanya menjadi "7K3P". */
    public static function normalizePickupCode(?string $code): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));

        return strlen($code) === 6 && str_starts_with($code, 'OW') ? substr($code, 2) : $code;
    }

    public function pickupCodeMatches(?string $given): bool
    {
        $expected = self::normalizePickupCode($this->pickup_code);
        $given = self::normalizePickupCode($given);

        return $expected !== '' && $given !== '' && hash_equals($expected, $given);
    }

    protected function casts(): array
    {
        return [
            'pickup_code' => 'encrypted',
            'reserved_at' => 'datetime',
            'pickup_deadline' => 'datetime',
            'borrowed_at' => 'date',
            'due_date' => 'date',
            'completed_at' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function handedOverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function fines(): HasManyThrough
    {
        return $this->hasManyThrough(Fine::class, LoanItem::class);
    }

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'loan_items');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', self::STATUS_ACTIVE);
    }

    /** Terlambat = borrowed dan due_date sebelum hari ini (dihitung saat dibaca). */
    public function scopeLate($query)
    {
        return $query->where('status', self::STATUS_BORROWED)
            ->where('due_date', '<', today()->toDateString());
    }

    protected function isLate(): Attribute
    {
        return Attribute::get(fn () => $this->status === self::STATUS_BORROWED
            && $this->due_date !== null
            && $this->due_date->lt(today()));
    }
}
