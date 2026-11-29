<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Kata sandi contoh hanya untuk pengembangan; wajib diganti atau dihapus sebelum deployment. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Admin Omah Wacan', 'admin@omahwacan.test', User::ROLE_ADMIN, null],
            ['Sinta Petugas', 'librarian@omahwacan.test', User::ROLE_LIBRARIAN, null],
            ['Budi Santoso', 'budi@omahwacan.test', User::ROLE_MEMBER, 'AGT-0001'],
            ['Sari Wulandari', 'sari@omahwacan.test', User::ROLE_MEMBER, 'AGT-0002'],
            ['Dewi Lestari', 'dewi@omahwacan.test', User::ROLE_MEMBER, 'AGT-0003'],
        ];

        foreach ($accounts as [$name, $email, $role, $memberNumber]) {
            $user = (new User)->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => 'password123',
                'role' => $role,
            ]);
            $user->save();

            if ($memberNumber !== null) {
                $user->member()->create([
                    'member_number' => $memberNumber,
                    'status' => 'active',
                    'identity_type' => 'ktp',
                    'identity_verified_at' => now(),
                ]);
            }
        }
    }
}
