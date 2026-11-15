<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Induk seluruh Form Request (Modul Bagian 11.3).
 * Wewenang diurus middleware dan Policy, bukan di sini — authorize() selalu true.
 */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** BR-44: email di-trim dan diubah menjadi huruf kecil sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => trim(strtolower((string) $this->input('email'))),
            ]);
        }
    }

    /** Format galat 422 seragam sesuai Modul Bagian 10.2. */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();

        throw new HttpResponseException(response()->json([
            'message' => $errors->first(),
            'errors' => $errors->toArray(),
        ], 422));
    }
}
