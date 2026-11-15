<?php

use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-16 09:00:00'));
});

/** Denda sebuah buku, diindeks menurut jenisnya. */
function finesOf(Loan $loan): Collection
{
    return Fine::where('loan_item_id', $loan->items->first()->id)->get()->keyBy('type');
}

test('S-09 a late return of a good book creates a late fine', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()], -3);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'good']])
        ->assertOk()
        ->assertJsonPath('data.status', 'returned');

    $fines = finesOf($loan);

    expect($fines)->toHaveCount(1)
        ->and($fines['late']->late_days)->toBe(3)
        ->and($fines['late']->amount)->toBe(3000)
        ->and($fines['late']->payment_status)->toBe('unpaid');
});

test('S-11 a damaged book that is late gets a damaged and a late fine and shrinks the stock', function () {
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan(makeMember(), [$book], -2);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'damaged']])->assertOk();

    $fines = finesOf($loan);
    $book->refresh();

    expect($fines['damaged']->amount)->toBe(50000)
        ->and($fines['late']->amount)->toBe(2000)
        ->and($book->total_copies)->toBe(4)
        ->and($book->available_copies)->toBe(4);
});

test('S-12 a book lost before the due date has no late fine', function () {
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan(makeMember(), [$book], 3);

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'lost']])->assertOk();

    $fines = finesOf($loan);

    expect($fines)->toHaveCount(1)
        ->and($fines['lost']->amount)->toBe(200000)
        ->and($book->refresh()->total_copies)->toBe(4);
});

test('BR-26 an on-time return of a good book creates no fine', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()], 0); // jatuh tempo hari ini

    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id]])->assertOk();

    expect(Fine::count())->toBe(0);
});

test('BR-20 the late fine is counted per book from its own due date', function () {
    $member = makeMember();
    $first = makeBorrowedLoan($member, [makeBook()], -5);
    $second = makeBorrowedLoan($member, [makeBook()], -3);

    staffReturns($first, [['loan_item_id' => $first->items->first()->id]])->assertOk();
    staffReturns($second, [['loan_item_id' => $second->items->first()->id]])->assertOk();

    expect(Fine::sum('amount'))->toEqual(8000);
});

test('S-13 payment settles all fines of a loan and unblocks ordering', function () {
    $member = makeMember();
    $librarian = makeUser('librarian');
    $loan = makeBorrowedLoan($member, [makeBook()], -2);
    staffReturns($loan, [['loan_item_id' => $loan->items->first()->id, 'condition' => 'damaged']], $librarian)->assertOk();

    asUser($member->user);
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'UNPAID_FINE');

    asUser($member->user);
    $this->putJson("/api/loans/{$loan->id}/pay")->assertForbidden();

    asUser($librarian);
    $this->putJson("/api/loans/{$loan->id}/pay")
        ->assertOk()
        ->assertJsonPath('total_paid', 52000)
        ->assertJsonPath('data.total_unpaid_fine', 0);

    Fine::all()->each(function (Fine $fine) use ($librarian) {
        expect($fine->payment_status)->toBe('paid')
            ->and($fine->paid_at)->not->toBeNull()
            ->and($fine->received_by)->toEqual($librarian->id);
    });

    asUser($member->user);
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])->assertCreated();

    asUser($librarian);
    $this->putJson("/api/loans/{$loan->id}/pay")
        ->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_STATUS');
});

test('the fine list filters by status, type, and member', function () {
    $sari = makeMember(['name' => 'Sari Wulandari']);
    $budi = makeMember(['name' => 'Budi Santoso']);
    $a = makeLoan($sari, [makeBook()], Loan::STATUS_RETURNED);
    $b = makeLoan($budi, [makeBook()], Loan::STATUS_RETURNED);
    makeFine($a->items->first(), 'late', 2000);
    makeFine($b->items->first(), 'damaged', 50000, 'paid');
    asUser(makeUser('librarian'));

    $this->getJson('/api/fines')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/fines?payment_status=unpaid')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/fines?type=damaged')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/fines?search=sari')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.member.name', 'Sari Wulandari');
});

test('S-20 a new late fine rate does not change fines that were already recorded', function () {
    $first = makeBorrowedLoan(makeMember(), [makeBook()], -3);
    staffReturns($first, [['loan_item_id' => $first->items->first()->id]])->assertOk();

    asUser(makeUser('admin'));
    $this->putJson('/api/settings', settingsPayload(['late_fine_per_day' => 2000]))
        ->assertOk()
        ->assertJsonPath('data.late_fine_per_day', 2000);

    $second = makeBorrowedLoan(makeMember(), [makeBook()], -2);
    staffReturns($second, [['loan_item_id' => $second->items->first()->id]])->assertOk();

    expect(finesOf($first)['late']->amount)->toBe(3000)
        ->and(finesOf($second)['late']->amount)->toBe(4000);
});

test('S-25a an admin corrects damaged to good before payment and the stock is restored', function () {
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan(makeMember(), [$book], 3);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'damaged']])->assertOk();
    expect($book->refresh()->total_copies)->toBe(4);

    asUser(makeUser('admin'));
    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'good'])
        ->assertOk()
        ->assertJsonPath('data.condition', 'good')
        ->assertJsonCount(0, 'data.fines');

    $book->refresh();

    expect(Fine::count())->toBe(0)
        ->and($book->total_copies)->toBe(5)
        ->and($book->available_copies)->toBe(5);
});

test('S-25a an admin corrects good to lost and a lost fine appears', function () {
    $book = makeBook(['total_copies' => 5]);
    $loan = makeBorrowedLoan(makeMember(), [$book], 3);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id]])->assertOk();

    asUser(makeUser('admin'));
    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'lost'])->assertOk();

    $book->refresh();

    expect(finesOf($loan)['lost']->amount)->toBe(200000)
        ->and($book->total_copies)->toBe(4)
        ->and($book->available_copies)->toBe(4);
});

test('S-25b a librarian cannot correct the condition', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()], 3);
    $item = $loan->items->first();
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'damaged']])->assertOk();

    asUser(makeUser('librarian'));
    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'good'])->assertForbidden();
});

test('S-25c a correction after the fine is paid is rejected', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()], 3);
    $item = $loan->items->first();
    $librarian = makeUser('librarian');
    staffReturns($loan, [['loan_item_id' => $item->id, 'condition' => 'damaged']], $librarian)->assertOk();

    asUser($librarian);
    $this->putJson("/api/loans/{$loan->id}/pay")->assertOk();

    asUser(makeUser('admin'));
    $this->putJson("/api/loan-items/{$item->id}/condition", ['condition' => 'good'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_STATUS');
});
