<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RequiresCaptcha;

class LoginRequest extends ApiRequest
{
    use RequiresCaptcha;

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            ...$this->captchaRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            ...$this->captchaMessages(),
        ];
    }
}
