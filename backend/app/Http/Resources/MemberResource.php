<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    /** Relasi user harus dimuat lebih dulu. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_number' => $this->member_number,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'status' => $this->status,
            'identity_type' => $this->identity_type,
            'identity_verified' => $this->isIdentityVerified(),
            'identity_verified_at' => $this->identity_verified_at?->toIso8601String(),
            'active_books' => $this->activeBookCount(),
        ];
    }
}
