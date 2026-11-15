<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreCategoryRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis buku wajib diisi.',
            'name.max' => 'Nama jenis buku terlalu panjang.',
            'name.unique' => 'Nama jenis buku sudah ada.',
        ];
    }
}
