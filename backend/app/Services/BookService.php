<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use Illuminate\Support\Facades\DB;

class BookService
{
    /** BR-41, BR-55: stok awal sama dengan total; peringatan buku ganda kecuali $confirm. */
    public function create(array $data, bool $confirm = false): Book
    {
        $data = $this->normalize($data);

        if (! $confirm && ($similar = $this->findSimilar($data))) {
            throw new BusinessRuleException(
                'SIMILAR_BOOK',
                "Buku ini sudah ada (stok {$similar->total_copies}). Tambah stok atau tetap buat baru?",
                409,
                ['similar' => $similar->only([
                    'id', 'title', 'author', 'publisher', 'published_year',
                    'total_copies', 'available_copies',
                ])],
            );
        }

        return Book::create($data + ['available_copies' => $data['total_copies']])->load('category');
    }

    /** BR-42, BR-43: available_copies bergeser sebesar selisih total_copies. */
    public function update(Book $book, array $data): Book
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($book, $data) {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            $outstanding = $book->total_copies - $book->available_copies;
            $newTotal = (int) $data['total_copies'];

            if ($newTotal < $outstanding) {
                throw new BusinessRuleException(
                    'INVALID_STOCK',
                    "Jumlah eksemplar tidak boleh lebih kecil dari jumlah yang sedang keluar ({$outstanding}).",
                    422,
                );
            }

            $data['available_copies'] = $newTotal - $outstanding;
            $book->update($data);

            return $book->load('category');
        });
    }

    /** BR-50: buku yang punya riwayat di loan_items tidak boleh dihapus. */
    public function delete(Book $book): void
    {
        if ($book->loanItems()->exists()) {
            throw BusinessRuleException::inUse();
        }

        $book->delete();
    }

    /**
     * BR-55: title, author, publisher, dan published_year sama.
     * Huruf besar-kecil diabaikan oleh collation utf8mb4_unicode_ci;
     * spasi berlebih sudah dibersihkan oleh normalize().
     */
    public function findSimilar(array $data): ?Book
    {
        $query = Book::query()
            ->where('title', $data['title'])
            ->where('author', $data['author']);

        foreach (['publisher', 'published_year'] as $field) {
            isset($data[$field])
                ? $query->where($field, $data[$field])
                : $query->whereNull($field);
        }

        return $query->first();
    }

    private function normalize(array $data): array
    {
        foreach (['title', 'author', 'publisher', 'shelf_location', 'isbn'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->clean($data[$field]);
            }
        }

        return $data;
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }
}
