<?php

namespace App\Http\Requests;

/** PUT /settings: kedelapan kunci wajib dikirim (Modul Bagian 7.10, 13.4). */
class UpdateSettingRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'loan_days' => ['required', 'integer', 'between:1,60'],
            'pickup_days' => ['required', 'integer', 'between:1,30'],
            'max_books' => ['required', 'integer', 'between:1,10'],
            'late_fine_per_day' => ['required', 'integer', 'between:0,100000'],
            'damaged_fine' => ['required', 'integer', 'between:0,10000000'],
            'lost_fine' => ['required', 'integer', 'between:0,10000000'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'loan_days.*' => 'Lama pinjam harus 1 sampai 60 hari.',
            'pickup_days.*' => 'Batas ambil harus 1 sampai 30 hari.',
            'max_books.*' => 'Maksimal buku harus 1 sampai 10.',
            'late_fine_per_day.*' => 'Tarif denda harus 0 sampai 100000.',
            'damaged_fine.*' => 'Nilai denda tidak valid.',
            'lost_fine.*' => 'Nilai denda tidak valid.',
            'opening_time.required' => 'Jam buka wajib diisi dengan format HH:MM.',
            'opening_time.date_format' => 'Jam buka wajib diisi dengan format HH:MM.',
            'closing_time.required' => 'Jam tutup wajib diisi dengan format HH:MM.',
            'closing_time.date_format' => 'Jam tutup wajib diisi dengan format HH:MM.',
            'closing_time.after' => 'Jam tutup harus lebih besar dari jam buka.',
        ];
    }
}
