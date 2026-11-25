<?php

namespace App\Http\Requests;

class StoreBookCoverRequest extends ApiRequest
{
    /** Batas 2 MB mengikuti upload_max_filesize bawaan PHP. */
    public function rules(): array
    {
        return [
            'cover' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'cover.required' => 'Pilih gambar sampul terlebih dahulu.',
            'cover.file' => 'Gambar sampul gagal diunggah. Coba lagi.',
            'cover.uploaded' => 'Gambar sampul gagal diunggah. Ukuran maksimal 2 MB.',
            'cover.image' => 'Sampul harus berupa gambar JPG, PNG, atau WebP.',
            'cover.mimes' => 'Sampul harus berupa gambar JPG, PNG, atau WebP.',
            'cover.max' => 'Ukuran gambar sampul maksimal 2 MB.',
        ];
    }
}
