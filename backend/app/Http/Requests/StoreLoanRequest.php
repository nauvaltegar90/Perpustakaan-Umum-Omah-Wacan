<?php

namespace App\Http\Requests;

use App\Services\SettingService;

class StoreLoanRequest extends ApiRequest
{
    public function rules(): array
    {
        $max = app(SettingService::class)->int('max_books');

        return [
            'book_ids' => ['required', 'array', 'min:1', "max:{$max}"],
            'book_ids.*' => ['integer', 'distinct', 'exists:books,id'],
        ];
    }

    public function messages(): array
    {
        $max = app(SettingService::class)->int('max_books');
        $text = "Pilih 1 sampai {$max} buku yang berbeda.";

        return [
            'book_ids.required' => $text,
            'book_ids.array' => $text,
            'book_ids.min' => $text,
            'book_ids.max' => $text,
            'book_ids.*.integer' => $text,
            'book_ids.*.distinct' => $text,
            'book_ids.*.exists' => $text,
        ];
    }
}
