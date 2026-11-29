<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Validation\Rule;

class VerifyIdentityRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'identity_type' => ['required', Rule::in(Member::IDENTITY_TYPES)],
        ];
    }

    public function messages(): array
    {
        return [
            'identity_type.required' => 'Pilih jenis kartu identitas yang ditunjukkan.',
            'identity_type.in' => 'Jenis kartu identitas tidak dikenal.',
        ];
    }
}
