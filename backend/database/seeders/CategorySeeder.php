<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Buku Umum', 'Buku Pendidikan', 'Buku Referensi', 'Buku Akademik'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
