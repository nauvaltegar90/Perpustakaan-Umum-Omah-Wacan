<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
 * Pembantu pembuatan data. Dibuat langsung lewat model agar tes tidak
 * bergantung pada factory dan role tidak pernah datang dari input.
 */

function makeUser(string $role = 'member', array $attributes = []): User
{
    $user = (new User)->forceFill(array_merge([
        'name' => ucfirst($role).' '.Str::random(4),
        'email' => strtolower($role).Str::lower(Str::random(8)).'@omahwacan.test',
        'password' => 'password123',
        'role' => $role,
    ], $attributes));
    $user->save();

    return $user;
}

function makeMember(array $userAttributes = [], array $memberAttributes = []): Member
{
    $user = makeUser('member', $userAttributes);

    return $user->member()->create(array_merge([
        'member_number' => 'AGT-'.Str::upper(Str::random(6)),
        'status' => 'active',
        'identity_type' => 'ktp',
        'identity_verified_at' => now(), // anggota buatan petugas; daftar mandiri menimpanya dengan null
    ], $memberAttributes));
}

function makeBook(array $attributes = []): Book
{
    $category = Category::firstOrCreate(['name' => 'Buku Umum']);
    $total = $attributes['total_copies'] ?? 5;

    return Book::create(array_merge([
        'category_id' => $category->id,
        'title' => 'Buku '.Str::random(6),
        'author' => 'Penulis Uji',
        'print_status' => 'in_print',
        'total_copies' => $total,
        'available_copies' => $total,
    ], $attributes));
}

/** Satu transaksi dengan satu baris loan_items per buku (stok tidak diubah). */
function makeLoan(Member $member, array $books, string $status = 'reserved', array $attributes = []): Loan
{
    $loan = Loan::create(array_merge([
        'member_id' => $member->id,
        'reserved_at' => now(),
        'pickup_deadline' => now()->addDays(2)->setTime(22, 0),
        'status' => $status,
    ], $attributes));

    foreach ($books as $book) {
        $loan->items()->create(['book_id' => $book->id]);
    }

    return $loan->load('items');
}

/** Pinjaman yang sedang berjalan; jatuh tempo $dueInDays hari dari hari ini (boleh negatif). */
function makeBorrowedLoan(Member $member, array $books, int $dueInDays = 7): Loan
{
    foreach ($books as $book) {
        $book->decrement('available_copies');
    }

    return makeLoan($member, $books, Loan::STATUS_BORROWED, [
        'borrowed_at' => today()->subDays(7 - $dueInDays),
        'due_date' => today()->addDays($dueInDays),
    ]);
}

function makeFine(LoanItem $item, string $type = 'late', int $amount = 1000, string $status = 'unpaid'): Fine
{
    return Fine::create([
        'loan_item_id' => $item->id,
        'type' => $type,
        'late_days' => $type === 'late' ? intdiv($amount, 1000) : null,
        'amount' => $amount,
        'payment_status' => $status,
    ]);
}

function asUser(User $user): void
{
    Sanctum::actingAs($user, ['*']);
}

/** Anggota memesan lewat API; mengembalikan transaksi yang terbentuk. */
function placeLoan(Member $member, array $books): Loan
{
    asUser($member->user);

    $id = test()->postJson('/api/loans', ['book_ids' => collect($books)->pluck('id')->all()])
        ->assertCreated()
        ->json('data.id');

    return Loan::with('items')->findOrFail($id);
}

/** Petugas menyerahkan pesanan lewat API. */
/** Kode pengambilan yang dilihat anggota di halamannya (tes membacanya langsung dari model). */
function pickupCode(Loan $loan): ?string
{
    return Loan::findOrFail($loan->id)->pickup_code;
}

function handOver(Loan $loan, ?User $staff = null): void
{
    $code = pickupCode($loan);
    asUser($staff ?? makeUser('librarian'));

    test()->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => $code])->assertOk();
}

/** Petugas menerima pengembalian. $rows = [['loan_item_id' => 1, 'condition' => 'damaged'], ...] */
function staffReturns(Loan $loan, array $rows, ?User $staff = null)
{
    asUser($staff ?? makeUser('librarian'));

    return test()->putJson("/api/loans/{$loan->id}/return", ['items' => $rows]);
}

function bookPayload(array $overrides = []): array
{
    $category = Category::firstOrCreate(['name' => 'Buku Umum']);

    return array_merge([
        'category_id' => $category->id,
        'title' => 'Buku Baru',
        'author' => 'Penulis Baru',
        'publisher' => null,
        'published_year' => null,
        'isbn' => null,
        'shelf_location' => null,
        'description' => null,
        'print_status' => 'in_print',
        'total_copies' => 3,
    ], $overrides);
}

function memberPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rina Wulandari',
        'email' => 'Rina@OmahWacan.test',
        'password' => 'sandiRina123',
        'password_confirmation' => 'sandiRina123',
        'phone' => '081298765432',
        'address' => 'Jl. Kenanga No. 8',
        'identity_type' => 'ktp',
    ], $overrides);
}

function settingsPayload(array $overrides = []): array
{
    return array_merge([
        'loan_days' => 7,
        'pickup_days' => 2,
        'max_books' => 3,
        'late_fine_per_day' => 1000,
        'damaged_fine' => 50000,
        'lost_fine' => 200000,
        'opening_time' => '07:00',
        'closing_time' => '22:00',
    ], $overrides);
}
