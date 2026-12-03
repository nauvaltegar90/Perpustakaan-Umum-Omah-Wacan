<?php

namespace App\Http\Requests;

class VerifyEmailRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:10']];
    }

    public function messages(): array
    {
        return ['code.required' => 'Masukkan kode 6 digit dari email.'];
    }
}
