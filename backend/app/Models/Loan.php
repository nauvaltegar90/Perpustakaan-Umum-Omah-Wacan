<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    public const STATUS_ACTIVE = [self::STATUS_RESERVED, self::STATUS_BORROWED];

    protected $fillable = [
        'member_id', 'handed_over_by', 'reserved_at', 'pickup_deadline',
        'borrowed_at', 'due_date', 'completed_at', 'status',
    ];

    protected function casts(): array
    {
        return [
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_ACTIVE);
    }

    /** Terlambat: borrowed dan due_date sebelum hari ini (Bagian 7.11). */
    public function scopeLate(Builder $query): Builder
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
