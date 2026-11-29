<?php

namespace App\Http\Resources;

use App\Services\FineService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanItemResource extends JsonResource
{
    /** Relasi book, receivedBy, dan fines harus dimuat lebih dulu. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book' => [
                'id' => $this->book->id,
                'title' => $this->book->title,
                'author' => $this->book->author,
                'print_status' => $this->book->print_status,
                // Tambahan (tidak mengubah field lama): agar sampul di halaman pesanan sama dengan katalog.
                'category_id' => $this->book->category_id,
                'cover_url' => $this->book->coverUrl(),
            ],
            'returned_at' => $this->returned_at?->toDateString(),
            'condition' => $this->condition,
            'received_by' => $this->receivedBy
                ? ['id' => $this->receivedBy->id, 'name' => $this->receivedBy->name]
                : null,
            'settled_at' => $this->settled_at?->toDateString(),
            'settlement' => $this->settlement,
            'running_late_fine' => app(FineService::class)->runningLateFine($this->resource),
            'fines' => FineResource::collection($this->whenLoaded('fines')),
        ];
    }
}
