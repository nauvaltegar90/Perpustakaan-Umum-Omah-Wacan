<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'name');

        $books = [
            ['Laskar Pelangi', 'Andrea Hirata', 'Buku Umum', 5, 'in_print', 'Rak A-1'],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Buku Umum', 4, 'in_print', 'Rak A-2'],
            ['Kumpulan Dongeng Nusantara', 'Tim Redaksi', 'Buku Umum', 6, 'in_print', 'Rak A-3'],
            ['Matematika Dasar untuk SMP', 'Tim Penyusun', 'Buku Pendidikan', 5, 'in_print', 'Rak B-1'],
            ['Panduan Belajar Bahasa Indonesia', 'Tim Penyusun', 'Buku Pendidikan', 4, 'in_print', 'Rak B-2'],
            ['Sejarah Indonesia Modern', 'M. C. Ricklefs', 'Buku Pendidikan', 2, 'out_of_print', 'Rak B-3'],
            ['Kamus Besar Bahasa Indonesia', 'Badan Bahasa', 'Buku Referensi', 2, 'in_print', 'Rak C-1'],
            ['Ensiklopedia Sains Populer', 'Tim Redaksi', 'Buku Referensi', 3, 'in_print', 'Rak C-2'],
            ['Metodologi Penelitian Kuantitatif', 'Tim Penyusun', 'Buku Akademik', 3, 'in_print', 'Rak D-1'],
            ['Pengantar Basis Data Relasional', 'Tim Penyusun', 'Buku Akademik', 2, 'in_print', 'Rak D-2'],
        ];

        foreach ($books as [$title, $author, $category, $total, $printStatus, $shelf]) {
            Book::create([
                'category_id' => $categories[$category],
                'title' => $title,
                'author' => $author,
                'shelf_location' => $shelf,
                'print_status' => $printStatus,
                'total_copies' => $total,
                'available_copies' => $total,
            ]);
        }
    }
}
