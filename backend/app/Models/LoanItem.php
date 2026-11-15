<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanItem extends Model
{
    public const CONDITION_GOOD = 'good';

    public const CONDITION_DAMAGED = 'damaged';

    public const CONDITION_LOST = 'lost';

    public const SETTLEMENT_RETURNED = 'returned';

    public const SETTLEMENT_PAID = 'paid';

    public const SETTLEMENT_REPLACED = 'replaced';

    protected $fillable = [
        'loan_id', 'book_id', 'returned_at', 'condition',
        'received_by', 'settled_at', 'settlement',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'date',
            'settled_at' => 'date',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function scopeUnsettled($query)
    {
        return $query->whereNull('settled_at');
    }
}
