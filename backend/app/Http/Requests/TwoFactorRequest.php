<?php

namespace App\Http\Requests;

/**
 * Tahap kedua login admin. ticket dari balasan /login; code = 6 digit dari
 * aplikasi authenticator, atau recovery_code = salah satu kode cadangan.
 * Untuk /two-factor/setup cukup ticket.
 */
class TwoFactorRequest extends ApiRequest
{
    public function rules(): array
    {
        $needsCode = ! $this->routeIs('two-factor.setup');

        return [
            'ticket' => ['required', 'string', 'max:100'],
            'code' => $needsCode
                ? ['required_without:recovery_code', 'nullable', 'string', 'max:10']
                : ['prohibited'],
            'recovery_code' => $this->routeIs('two-factor.challenge')
                ? ['nullable', 'string', 'max:20']
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket.required' => 'Waktu verifikasi sudah habis. Silakan masuk lagi dari awal.',
            'code.required_without' => 'Masukkan kode 6 digit dari aplikasi authenticator.',
        ];
    }
}
