<?php

namespace App\Http\Requests;

/**
 * Daftar mandiri pengunjung. Aturannya sama dengan pendaftaran oleh petugas,
 * ditambah: nomor telepon wajib dan pernyataan akan menunjukkan kartu identitas.
 */
class RegisterRequest extends StoreMemberRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9 +\-]+$/'],
            'identity_confirmed' => ['accepted'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon tidak valid.',
            'identity_type.required' => 'Pilih kartu identitas yang akan kamu bawa.',
            'identity_confirmed.accepted' => 'Centang pernyataan kartu identitas untuk melanjutkan.',
        ]);
    }
}
