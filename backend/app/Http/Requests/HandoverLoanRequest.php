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
        ];
    }

    public function messages(): array
    {
        return [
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
}
