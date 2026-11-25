<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'publisher' => $this->publisher,
            'published_year' => $this->published_year,
            'isbn' => $this->isbn,
            'shelf_location' => $this->shelf_location,
            'description' => $this->description,
            // ?v= berubah setiap sampul diganti, jadi peramban tidak menampilkan gambar lama.
            'cover_url' => $this->cover_path
                ? url("/api/books/{$this->id}/cover").'?v='.pathinfo($this->cover_path, PATHINFO_FILENAME)
                : null,
            'print_status' => $this->print_status,
            'category' => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null,
            'total_copies' => $this->total_copies,
            'available_copies' => $this->available_copies,
        ];
    }
}
