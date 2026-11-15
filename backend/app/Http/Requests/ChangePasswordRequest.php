<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

/** BR-47: kata sandi minimal 8 karakter, wajib mengandung huruf dan angka. */
class ChangePasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ];
    }
}
