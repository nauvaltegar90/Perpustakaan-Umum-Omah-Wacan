<?php

use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Senin, supaya batas ambil jatuh pada Rabu pukul 22.00 (BR-04).
    $this->travelTo(Carbon::parse('2026-11-16 09:00:00'));
});

test('S-01 reservation succeeds and holds one copy', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5]);
    asUser($member->user);

    $this->postJson('/api/loans', ['book_ids' => [$book->id]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'reserved')
        ->assertJsonCount(1, 'data.items');

    $loan = Loan::firstOrFail();

    expect($loan->pickup_deadline->format('Y-m-d H:i'))->toBe('2026-11-18 22:00')
        ->and($loan->items)->toHaveCount(1)
        ->and($book->refresh()->available_copies)->toBe(4);
});

test('S-02 reservation is rejected when stock runs out and nothing changes', function () {
    $book = makeBook(['total_copies' => 2]);
    placeLoan(makeMember(), [$book]);
    placeLoan(makeMember(), [$book]);

    asUser(makeMember()->user);
    $this->postJson('/api/loans', ['book_ids' => [$book->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'OUT_OF_STOCK');

    expect($book->refresh()->available_copies)->toBe(0)
        ->and(Loan::count())->toBe(2);
});

test('S-02 one out-of-stock title rolls back the whole order (BR-07)', function () {
    $available = makeBook(['total_copies' => 3]);
    $soldOut = makeBook(['total_copies' => 1, 'available_copies' => 0]);
    asUser(makeMember()->user);

    $this->postJson('/api/loans', ['book_ids' => [$available->id, $soldOut->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'OUT_OF_STOCK');

    expect($available->refresh()->available_copies)->toBe(3)
        ->and(Loan::count())->toBe(0);
});

test('S-03 reservation is rejected when the member already holds 3 books', function () {
    $member = makeMember();
    makeLoan($member, [makeBook(), makeBook(), makeBook()]);
    $fourth = makeBook(['total_copies' => 5]);
    asUser($member->user);

    $this->postJson('/api/loans', ['book_ids' => [$fourth->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'BOOK_LIMIT_REACHED');

    expect($fourth->refresh()->available_copies)->toBe(5);
});

test('BR-05 the quota counts books, not loans', function () {
    $member = makeMember();
    makeLoan($member, [makeBook(), makeBook()]); // satu transaksi, dua buku
    asUser($member->user);

    $this->getJson('/api/my/quota')->assertOk()->assertJsonPath('data.active', 2);

    // satu buku lagi masih boleh (2 + 1 = 3), dua buku sekaligus tidak (2 + 2 = 4)
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id, makeBook()->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'BOOK_LIMIT_REACHED');
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])->assertCreated();
});

test('S-04 reservation is rejected when the title is already active', function () {
    $member = makeMember();
    $book = makeBook();
    makeLoan($member, [$book]);
    asUser($member->user);

    $this->postJson('/api/loans', ['book_ids' => [$book->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'TITLE_ALREADY_ACTIVE');
});

test('S-05 reservation is rejected when the member has an unpaid fine', function () {
    $member = makeMember();
    $old = makeLoan($member, [makeBook()], Loan::STATUS_RETURNED);
    makeFine($old->items->first());
    asUser($member->user);

    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'UNPAID_FINE');
});

test('an order must list 1 to max_books different existing titles', function () {
    $book = makeBook();
    asUser(makeMember()->user);

    $this->postJson('/api/loans', ['book_ids' => []])->assertUnprocessable();
    $this->postJson('/api/loans', ['book_ids' => [$book->id, $book->id]])->assertUnprocessable();
    $this->postJson('/api/loans', ['book_ids' => [999999]])->assertUnprocessable();
    $this->postJson('/api/loans', ['book_ids' => collect(range(1, 4))->map(fn () => makeBook()->id)->all()])
        ->assertUnprocessable();
});

test('S-06 hand over starts the loan and leaves the stock untouched', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5]);
    $loan = placeLoan($member, [$book]);
    $librarian = makeUser('librarian');

    asUser($librarian);
    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => pickupCode($loan)])
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed');

    $loan->refresh();

    expect($loan->borrowed_at->toDateString())->toBe('2026-11-16')
        ->and($loan->due_date->toDateString())->toBe('2026-11-23')
        ->and($loan->handed_over_by)->toEqual($librarian->id)
        ->and($book->refresh()->available_copies)->toBe(4);
});

test('S-07 hand over after the pickup deadline is rejected', function () {
    $loan = makeLoan(makeMember(), [makeBook()], Loan::STATUS_RESERVED, [
        'pickup_deadline' => now()->subHour(),
    ]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$loan->id}/handover")
        ->assertStatus(409)
        ->assertJsonPath('code', 'PICKUP_DEADLINE_PASSED');

    expect($loan->refresh()->status)->toBe('reserved');
});

test('BR-08 only a reserved loan can be handed over', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$loan->id}/handover")
        ->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_STATUS');
});

test('S-08 an on-time return of a good book settles it and frees the copy', function () {
    $book = makeBook(['total_copies' => 5]);
    $loan = placeLoan(makeMember(), [$book]);
    handOver($loan);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id]])
        ->assertOk()
        ->assertJsonPath('data.status', 'returned');

    $item = $loan->items->first()->refresh();

    expect($item->condition)->toBe('good')
        ->and($item->returned_at->toDateString())->toBe('2026-11-16')
        ->and($item->settled_at->toDateString())->toBe('2026-11-16')
        ->and($book->refresh()->available_copies)->toBe(5)
        ->and(Fine::count())->toBe(0)
        ->and($loan->refresh()->completed_at->toDateString())->toBe('2026-11-16');
});

test('S-10 a partial return keeps the loan borrowed and frees one quota slot', function () {
    $member = makeMember();
    $loan = placeLoan($member, [makeBook(), makeBook()]);
    handOver($loan);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id]])
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed');

    expect(LoanItem::whereNull('settled_at')->count())->toBe(1);

    asUser($member->user);
    $this->getJson('/api/my/quota')->assertOk()->assertJsonPath('data.active', 1);
});

test('a return only accepts items of that loan that are not returned yet', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()]);
    $other = makeBorrowedLoan(makeMember(), [makeBook()]);
    $item = $loan->items->first();

    staffReturns($loan, [])->assertUnprocessable();
    staffReturns($loan, [['loan_item_id' => $other->items->first()->id]])->assertUnprocessable();
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'x']])->assertUnprocessable();

    staffReturns($loan, [['loan_item_id' => $item->id]])->assertOk();
    staffReturns($loan, [['loan_item_id' => $item->id]])->assertUnprocessable();
});

test('returning on a loan that is not borrowed is rejected with INVALID_STATUS', function () {
    $loan = makeLoan(makeMember(), [makeBook()]); // masih reserved

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id]])
        ->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_STATUS');
});

test('S-15a a member cancels a reserved order and the stock comes back', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5]);
    $loan = placeLoan($member, [$book]);
    expect($book->refresh()->available_copies)->toBe(4);

    asUser($member->user);
    $this->putJson("/api/loans/{$loan->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($book->refresh()->available_copies)->toBe(5);
});

test('S-15b a borrowed loan cannot be cancelled', function () {
    $member = makeMember();
    $loan = makeBorrowedLoan($member, [makeBook()]);
    asUser($member->user);

    $this->putJson("/api/loans/{$loan->id}/cancel")
        ->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_STATUS');
});

test('BR-35 staff may cancel a reserved order of a member', function () {
    $loan = makeLoan(makeMember(), [makeBook()]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$loan->id}/cancel")->assertOk();
});

test('the loan list filters by status, late, and search', function () {
    $budi = makeMember(['name' => 'Budi Santoso']);
    $late = makeBorrowedLoan($budi, [makeBook(['title' => 'Laskar Pelangi'])], -2);
    makeBorrowedLoan(makeMember(), [makeBook()], 5);
    asUser(makeUser('librarian'));

    $this->getJson('/api/loans?status=borrowed')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/loans?status=late')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $late->id)
        ->assertJsonPath('data.0.is_late', true);
    $this->getJson('/api/loans?search=laskar')->assertOk()->assertJsonCount(1, 'data');
});

test('my loans split into active and history and my fines show the total', function () {
    $member = makeMember();
    makeLoan($member, [makeBook()]);
    $done = makeLoan($member, [makeBook()], Loan::STATUS_RETURNED);
    makeFine($done->items->first(), 'late', 3000);
    asUser($member->user);

    $this->getJson('/api/my/loans')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/my/loans?group=history')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/my/fines')->assertOk()->assertJsonPath('total_unpaid', 3000);
});

test('the dashboard counts reflect the loans', function () {
    makeLoan(makeMember(), [makeBook()]);
    makeBorrowedLoan(makeMember(), [makeBook()], -2);
    asUser(makeUser('librarian'));

    $this->getJson('/api/dashboard/stats')
        ->assertOk()
        ->assertJsonPath('data.pending_pickup', 1)
        ->assertJsonPath('data.borrowed', 1)
        ->assertJsonPath('data.late', 1)
        ->assertJsonCount(1, 'data.expiring_soon')
        ->assertJsonCount(1, 'data.late_loans');
});
