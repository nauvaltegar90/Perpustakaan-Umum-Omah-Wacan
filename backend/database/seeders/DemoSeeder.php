<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Opsional, tidak dipanggil otomatis: php artisan db:seed --class=DemoSeeder
 * Jalankan setelah migrate:fresh --seed, dan hanya sekali.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $librarian = User::where('email', 'librarian@omahwacan.test')->firstOrFail();
        $member = fn (string $email) => Member::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
        $book = fn (string $title) => Book::where('title', $title)->firstOrFail();

        DB::transaction(function () use ($librarian, $member, $book) {
            // Budi: borrowed, jatuh tempo tiga hari lalu (uji pengembalian terlambat)
            $laskar = $book('Laskar Pelangi');
            $loan = Loan::create([
                'member_id' => $member('budi@omahwacan.test')->id,
                'handed_over_by' => $librarian->id,
                'reserved_at' => now()->subDays(10),
                'pickup_deadline' => now()->subDays(8),
                'borrowed_at' => today()->subDays(10),
                'due_date' => today()->subDays(3),
                'status' => Loan::STATUS_BORROWED,
            ]);
            $loan->items()->create(['book_id' => $laskar->id]);
            $laskar->decrement('available_copies');

            // Sari: reserved, batas ambil lewat satu jam (uji kadaluarsa dan penolakan serah)
            $bumi = $book('Bumi Manusia');
            $loan = Loan::create([
                'member_id' => $member('sari@omahwacan.test')->id,
                'reserved_at' => now()->subDays(2),
                'pickup_deadline' => now()->subHour(),
                'status' => Loan::STATUS_RESERVED,
            ]);
            $loan->items()->create(['book_id' => $bumi->id]);
            $bumi->decrement('available_copies');

            // Dewi: returned, satu denda late unpaid (uji penolakan pesan dan pembayaran)
            $bahasa = $book('Panduan Belajar Bahasa Indonesia');
            $loan = Loan::create([
                'member_id' => $member('dewi@omahwacan.test')->id,
                'handed_over_by' => $librarian->id,
                'reserved_at' => now()->subDays(20),
                'pickup_deadline' => now()->subDays(18),
                'borrowed_at' => today()->subDays(17),
                'due_date' => today()->subDays(10),
                'completed_at' => today()->subDays(8),
                'status' => Loan::STATUS_RETURNED,
            ]);
            $item = $loan->items()->create([
                'book_id' => $bahasa->id,
                'returned_at' => today()->subDays(8),
                'condition' => 'good',
                'received_by' => $librarian->id,
                'settled_at' => today()->subDays(8),
                'settlement' => 'returned',
            ]);
            $item->fines()->create([
                'type' => 'late',
                'late_days' => 2,
                'amount' => 2000,
                'payment_status' => 'unpaid',
            ]);
        });
    }
}
