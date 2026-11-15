<?php

use App\Models\Fine;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-16 09:00:00'));
});

/** Satu buku dikembalikan dengan kondisi tertentu; jatuh tempo $dueInDays hari dari hari ini. */
function loanWithReturnedBook(string $condition, int $dueInDays, array $bookAttributes = []): array
{
    $book = makeBook($bookAttributes + ['total_copies' => 5]);
    $loan = makeBorrowedLoan(makeMember(), [$book], $dueInDays);
    $item = $loan->items->first();

    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => $condition]])->assertOk();

    return [$loan->refresh(), $item->refresh(), $book->refresh()];
}

test('S-22 the running late fine grows per day while a damaged book is unsettled', function () {
    [$loan] = loanWithReturnedBook('damaged', -2);

    asUser(makeUser('librarian'));
    $this->getJson("/api/loans/{$loan->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed')
        ->assertJsonPath('data.items.0.settled_at', null)
        ->assertJsonPath('data.items.0.running_late_fine', 2000);

    expect(Fine::where('type', 'late')->count())->toBe(0);

    $this->travelTo(now()->addDay());

    $this->getJson("/api/loans/{$loan->id}")
        ->assertOk()
        ->assertJsonPath('data.items.0.running_late_fine', 3000);

    expect(Fine::where('type', 'late')->count())->toBe(0);
});

test('BR-17 an unsettled bad book keeps the loan borrowed and the quota used', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan($member, [$book], 3);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'damaged']])
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed');

    $book->refresh();

    expect($book->total_copies)->toBe(4)
        ->and($book->available_copies)->toBe(4)
        ->and($loan->refresh()->completed_at)->toBeNull();

    asUser($member->user);
    $this->getJson('/api/my/quota')->assertOk()->assertJsonPath('data.active', 1);
});

test('BR-31 payment settles an unsettled bad book and counts the late fine until today', function () {
    [$loan, $item] = loanWithReturnedBook('damaged', -2);

    asUser(makeUser('librarian'));
    $this->putJson("/api/loans/{$loan->id}/pay")
        ->assertOk()
        ->assertJsonPath('total_paid', 52000)
        ->assertJsonPath('data.status', 'returned')
        ->assertJsonPath('data.items.0.running_late_fine', 0);

    $item->refresh();

    expect($item->settlement)->toBe('paid')
        ->and($item->settled_at->toDateString())->toBe('2026-11-16')
        ->and(Fine::where('payment_status', 'paid')->count())->toBe(2)
        ->and(Fine::where('type', 'late')->value('late_days'))->toBe(2)
        ->and($loan->refresh()->completed_at->toDateString())->toBe('2026-11-16');
});

test('BR-31 paying a loan that still has an unreturned book keeps it borrowed', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook(), makeBook()], -1);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'lost']])->assertOk();

    asUser(makeUser('librarian'));
    $this->putJson("/api/loans/{$loan->id}/pay")
        ->assertOk()
        ->assertJsonPath('total_paid', 201000) // hilang 200000 + terlambat 1 hari
        ->assertJsonPath('data.status', 'borrowed');
});

test('S-23 a replacement book waives the lost fine, keeps the late fine, and restores the stock', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan($member, [$book], -4);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'lost']])->assertOk();
    expect($book->refresh()->total_copies)->toBe(4);

    asUser(makeUser('librarian'));
    $this->putJson("/api/loan-items/{$item->id}/replace")
        ->assertOk()
        ->assertJsonPath('data.settlement', 'replaced');

    $item->refresh();
    $fines = Fine::where('loan_item_id', $item->id)->get()->keyBy('type');
    $book->refresh();

    expect($fines['lost']->payment_status)->toBe('waived')
        ->and($fines['late']->amount)->toBe(4000)
        ->and($fines['late']->payment_status)->toBe('unpaid')
        ->and($item->settled_at->toDateString())->toBe('2026-11-16')
        ->and($book->total_copies)->toBe(5)
        ->and($book->available_copies)->toBe(5)
        ->and($loan->refresh()->status)->toBe('returned');

    // K-24: denda terlambat tetap harus dibayar, setelah itu anggota boleh memesan lagi.
    asUser($member->user);
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'UNPAID_FINE');

    asUser(makeUser('librarian'));
    $this->putJson("/api/loans/{$loan->id}/pay")->assertOk()->assertJsonPath('total_paid', 4000);

    asUser($member->user);
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])->assertCreated();
});

test('S-24 a replacement for an out of print title is rejected and only payment settles it', function () {
    $book = makeBook(['total_copies' => 5, 'print_status' => 'out_of_print']);
    $loan = makeBorrowedLoan(makeMember(), [$book], -4);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'lost']])->assertOk();

    asUser(makeUser('librarian'));
    $this->putJson("/api/loan-items/{$item->id}/replace")
        ->assertStatus(409)
        ->assertJsonPath('code', 'OUT_OF_PRINT');

    expect($item->refresh()->settled_at)->toBeNull()
        ->and($book->refresh()->total_copies)->toBe(4);

    $this->putJson("/api/loans/{$loan->id}/pay")
        ->assertOk()
        ->assertJsonPath('total_paid', 204000);

    expect($item->refresh()->settlement)->toBe('paid');
});

test('replace is rejected for an unreturned, good, or settled book and for a member', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook(), makeBook(), makeBook()], 3);
    [$notReturned, $good, $lost] = $loan->items->all();

    staffReturns($loan, [
        ['loan_item_id' => $good->id, 'condition' => 'good'],
        ['loan_item_id' => $lost->id, 'condition' => 'lost'],
    ])->assertOk();

    asUser(makeUser('librarian'));
    $this->putJson("/api/loan-items/{$notReturned->id}/replace")
        ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS');
    $this->putJson("/api/loan-items/{$good->id}/replace")
        ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS');

    $this->putJson("/api/loan-items/{$lost->id}/replace")->assertOk();
    $this->putJson("/api/loan-items/{$lost->id}/replace")
        ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS');

    asUser(makeMember()->user);
    $this->putJson("/api/loan-items/{$good->id}/replace")->assertForbidden();
});

test('S-25 correcting a settled good book to lost reopens the loan and back to good closes it', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()], 3);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id]])
        ->assertOk()
        ->assertJsonPath('data.status', 'returned');

    asUser(makeUser('admin'));
    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'lost'])
        ->assertOk()
        ->assertJsonPath('data.settled_at', null);

    expect($loan->refresh()->status)->toBe('borrowed')
        ->and($loan->completed_at)->toBeNull();

    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'good'])
        ->assertOk()
        ->assertJsonPath('data.settlement', 'returned');

    expect($loan->refresh()->status)->toBe('returned');
});
