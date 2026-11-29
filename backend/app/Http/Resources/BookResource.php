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
            'cover_url' => $this->resource->coverUrl(),
            'print_status' => $this->print_status,
            'category' => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null,
            'total_copies' => $this->total_copies,
            'available_copies' => $this->available_copies,
        ];
    }
}
