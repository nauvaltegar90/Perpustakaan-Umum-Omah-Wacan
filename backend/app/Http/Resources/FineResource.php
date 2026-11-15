<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FineResource extends JsonResource
{
    /**
     * member dan book hanya muncul pada daftar denda, yaitu bila
     * loanItem.loan dimuat; di dalam LoanItemResource keduanya dihilangkan.
     */
    public function toArray(Request $request): array
    {
        $item = $this->relationLoaded('loanItem') ? $this->loanItem : null;
        $loan = $item && $item->relationLoaded('loan') ? $item->loan : null;

        return [
            'id' => $this->id,
            'loan_item_id' => $this->loan_item_id,
            'loan_id' => $item?->loan_id,
            'type' => $this->type,
            'late_days' => $this->late_days,
            'amount' => $this->amount,
            'payment_status' => $this->payment_status,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'received_by' => $this->receivedBy
                ? ['id' => $this->receivedBy->id, 'name' => $this->receivedBy->name]
                : null,
            'member' => $this->when($loan !== null, fn () => [
                'id' => $loan->member->id,
                'member_number' => $loan->member->member_number,
                'name' => $loan->member->user->name,
            ]),
            'book' => $this->when($item && $item->relationLoaded('book'), fn () => [
                'id' => $item->book->id,
                'title' => $item->book->title,
            ]),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
