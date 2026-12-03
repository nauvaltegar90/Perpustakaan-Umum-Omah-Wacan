<?php

namespace App\Http\Resources;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /** Pakai Loan::WITH agar tidak terjadi query berulang. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'is_late' => $this->is_late,
            'reserved_at' => $this->reserved_at->toIso8601String(),
            'pickup_deadline' => $this->pickup_deadline->toIso8601String(),
            // Hanya untuk pemilik pesanan yang belum diambil. Petugas tidak pernah melihatnya,
            // karena kode adalah bukti dari pihak anggota.
            'pickup_code' => $this->when(
                $this->status === Loan::STATUS_RESERVED && $request->user()?->id === $this->member->user_id,
                fn () => $this->pickup_code,
            ),
            'pickup_method' => $this->pickup_method,
            'borrowed_at' => $this->borrowed_at?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'completed_at' => $this->completed_at?->toDateString(),
            'member' => [
                'id' => $this->member->id,
                'member_number' => $this->member->member_number,
                'name' => $this->member->user->name,
                'identity_type' => $this->member->identity_type,
                'identity_verified' => $this->member->isIdentityVerified(),
            ],
            'handed_over_by' => $this->handedOverBy
                ? ['id' => $this->handedOverBy->id, 'name' => $this->handedOverBy->name]
                : null,
            'items' => LoanItemResource::collection($this->items),
            'total_unpaid_fine' => (int) $this->items
                ->flatMap(fn ($item) => $item->fines)
                ->where('payment_status', 'unpaid')
                ->sum('amount'),
        ];
    }
}
