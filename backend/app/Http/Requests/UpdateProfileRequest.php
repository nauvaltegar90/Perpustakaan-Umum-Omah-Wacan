<?php

namespace App\Http\Requests;

/** PUT /me/profile — hanya telepon dan alamat anggota sendiri. */
class UpdateProfileRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
        ];
    }
}
