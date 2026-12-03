<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Validation\Rule;

/**
 * Penyerahan buku. Untuk anggota yang belum terverifikasi, petugas mengirim jenis
 * kartu identitas yang ditunjukkan dan menyatakan sudah mencocokkannya.
 */
class HandoverLoanRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'identity_type' => ['nullable', 'required_with:identity_checked', Rule::in(Member::IDENTITY_TYPES)],
            // "accepted" selalu berjalan, jadi dilewati bila petugas tidak mengirim apa pun.
            'identity_checked' => [
                Rule::excludeIf(! $this->has('identity_type') && ! $this->has('identity_checked')),
                'accepted',
            ],
            'pickup_code' => ['nullable', 'string', 'max:20'],
            'pickup_code_skipped' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pickup_code.max' => 'Kode pengambilan terlalu panjang.',
            'identity_type.required_with' => 'Pilih jenis kartu identitas yang ditunjukkan.',
            'identity_type.in' => 'Jenis kartu identitas tidak dikenal.',
            'identity_checked.required_with' => 'Centang bahwa kartu identitas sudah dicocokkan.',
            'identity_checked.accepted' => 'Centang bahwa kartu identitas sudah dicocokkan.',
        ];
    }

    /** Jenis kartu hanya dipakai bila petugas sudah menyatakan mencocokkannya. */
    public function identityType(): ?string
    {
        return $this->boolean('identity_checked') ? $this->validated('identity_type') : null;
    }

    public function pickupCode(): ?string
    {
        return $this->validated('pickup_code');
    }

    /** Anggota tidak membawa kode; petugas menyatakan sudah mengecek lewat akun anggota. */
    public function pickupCodeSkipped(): bool
    {
        return $this->boolean('pickup_code_skipped');
    }
}
