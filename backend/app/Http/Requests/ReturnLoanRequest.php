<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ReturnLoanRequest extends ApiRequest
{
    public function rules(): array
    {
        $loan = $this->route('loan');

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.loan_item_id' => [
                'required', 'integer', 'distinct',
                // Harus milik transaksi ini dan belum dikembalikan.
                Rule::exists('loan_items', 'id')->where(
                    fn ($q) => $q->where('loan_id', $loan->id)->whereNull('returned_at')
                ),
            ],
            'items.*.condition' => ['nullable', Rule::in(['good', 'damaged', 'lost'])],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Pilih minimal satu buku yang dikembalikan.',
            'items.array' => 'Pilih minimal satu buku yang dikembalikan.',
            'items.min' => 'Pilih minimal satu buku yang dikembalikan.',
            'items.*.loan_item_id.required' => 'Buku tidak ditemukan pada transaksi ini.',
            'items.*.loan_item_id.integer' => 'Buku tidak ditemukan pada transaksi ini.',
            'items.*.loan_item_id.distinct' => 'Buku tidak ditemukan pada transaksi ini.',
            'items.*.loan_item_id.exists' => 'Buku tidak ditemukan pada transaksi ini.',
            'items.*.condition.in' => 'Kondisi buku tidak valid.',
        ];
    }
}
