<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    public const PRINT_IN = 'in_print';

    public const PRINT_OUT = 'out_of_print';

    protected $fillable = [
        'category_id', 'title', 'author', 'publisher', 'published_year', 'isbn',
        'shelf_location', 'description', 'print_status', 'total_copies', 'available_copies',
        'cover_path',
    ];

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'total_copies' => 'integer',
            'available_copies' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('available_copies', '>', 0);
    }

    /** ?v= berubah setiap sampul diganti, jadi peramban tidak menampilkan gambar lama. */
    public function coverUrl(): ?string
    {
        return $this->cover_path
            ? url("/api/books/{$this->id}/cover").'?v='.pathinfo($this->cover_path, PATHINFO_FILENAME)
            : null;
    }
}
