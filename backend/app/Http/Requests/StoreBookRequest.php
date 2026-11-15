<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreBookRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:'.now()->year],
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique('books', 'isbn')],
            'shelf_location' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'print_status' => ['required', Rule::in(['in_print', 'out_of_print'])],
            'total_copies' => ['required', 'integer', 'min:0', 'max:9999'],
            'confirm' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Jenis buku wajib dipilih.',
            'category_id.integer' => 'Jenis buku wajib dipilih.',
            'category_id.exists' => 'Jenis buku wajib dipilih.',
            'title.required' => 'Judul wajib diisi.',
            'title.max' => 'Judul terlalu panjang.',
            'author.required' => 'Penulis wajib diisi.',
            'author.max' => 'Penulis terlalu panjang.',
            'publisher.max' => 'Penerbit terlalu panjang.',
            'published_year.integer' => 'Tahun terbit tidak valid.',
            'published_year.min' => 'Tahun terbit tidak valid.',
            'published_year.max' => 'Tahun terbit tidak valid.',
            'isbn.max' => 'ISBN terlalu panjang.',
            'isbn.unique' => 'ISBN sudah terdaftar.',
            'shelf_location.max' => 'Lokasi rak terlalu panjang.',
            'print_status.required' => 'Status penerbitan tidak valid.',
            'print_status.in' => 'Status penerbitan tidak valid.',
            'total_copies.required' => 'Jumlah eksemplar harus berupa angka 0 sampai 9999.',
            'total_copies.integer' => 'Jumlah eksemplar harus berupa angka 0 sampai 9999.',
            'total_copies.min' => 'Jumlah eksemplar harus berupa angka 0 sampai 9999.',
            'total_copies.max' => 'Jumlah eksemplar harus berupa angka 0 sampai 9999.',
        ];
    }
}
