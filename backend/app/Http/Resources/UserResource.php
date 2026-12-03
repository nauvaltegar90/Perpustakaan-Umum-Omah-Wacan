<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'email_verified' => $this->hasVerifiedEmail(),
            // null bila role bukan member (Modul Bagian 10.4).
            'member' => $this->member ? [
                'id' => $this->member->id,
                'member_number' => $this->member->member_number,
                'phone' => $this->member->phone,
                'address' => $this->member->address,
                'status' => $this->member->status,
                'identity_type' => $this->member->identity_type,
                'identity_verified' => $this->member->isIdentityVerified(),
            ] : null,
        ];
    }
}
