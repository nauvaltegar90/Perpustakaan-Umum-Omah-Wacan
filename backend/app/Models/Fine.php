<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    public const TYPE_LATE = 'late';

    public const TYPE_DAMAGED = 'damaged';

    public const TYPE_LOST = 'lost';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_WAIVED = 'waived';

    protected $fillable = [
        'loan_item_id', 'type', 'late_days', 'amount',
        'payment_status', 'paid_at', 'received_by',
    ];

    protected function casts(): array
    {
        return [
            'late_days' => 'integer',
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('payment_status', self::PAYMENT_UNPAID);
    }
}
