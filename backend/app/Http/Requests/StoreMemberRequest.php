<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreMemberRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +\-]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'identity_type' => ['required', Rule::in(Member::IDENTITY_TYPES)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama terlalu panjang.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email terlalu panjang.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'phone.max' => 'Nomor telepon tidak valid.',
            'phone.regex' => 'Nomor telepon tidak valid.',
            'address.max' => 'Alamat terlalu panjang.',
            'identity_type.required' => 'Pilih jenis kartu identitas.',
            'identity_type.in' => 'Jenis kartu identitas tidak dikenal.',
        ];
    }
}
