<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

class ResetMemberPasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
