<?php

use App\Models\Loan;
use Illuminate\Support\Facades\DB;

test('every new order gets its own pickup code that only the member sees', function () {
    $member = makeMember();
    $loan = placeLoan($member, [makeBook()]);
    $other = placeLoan(makeMember(), [makeBook()]);

    $code = pickupCode($loan);
    expect($code)->toMatch('/^OW-[A-HJ-NP-Z2-9]{4}$/')
        ->and($code)->not->toBe(pickupCode($other));

    asUser($member->user);
    $this->getJson("/api/loans/{$loan->id}")->assertOk()->assertJsonPath('data.pickup_code', $code);
    $this->getJson('/api/my/loans')->assertOk()->assertJsonPath('data.0.pickup_code', $code);

    asUser(makeUser('librarian'));
    $this->getJson("/api/loans/{$loan->id}")->assertOk()->assertJsonMissingPath('data.pickup_code');
    $this->getJson('/api/loans')->assertOk()->assertJsonMissingPath('data.0.pickup_code');
});

test('the code is stored encrypted in the database', function () {
    $loan = placeLoan(makeMember(), [makeBook()]);
    $raw = DB::table('loans')->where('id', $loan->id)->value('pickup_code');

    expect($raw)->not->toBe(pickupCode($loan))->not->toContain('OW-');
});

test('the right code hands the books over, in any spelling', function (string $spelling) {
    $loan = placeLoan(makeMember(), [makeBook()]);
    $given = str_replace('#', substr(pickupCode($loan), 3), $spelling);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => $given])
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed')
        ->assertJsonPath('data.pickup_method', 'code');

    // Kode sudah terpakai dan dihapus.
    expect(pickupCode($loan))->toBeNull();
})->with(['OW-#', 'ow-#', 'OW#', '#', ' ow # ']);

test('a missing or wrong code keeps the order waiting', function () {
    $loan = placeLoan(makeMember(), [makeBook()]);
    $other = placeLoan(makeMember(), [makeBook()]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$loan->id}/handover")
        ->assertUnprocessable()->assertJsonPath('code', 'PICKUP_CODE_REQUIRED');

    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => 'OW-ZZZZ'])
        ->assertUnprocessable()->assertJsonPath('code', 'PICKUP_CODE_INVALID');

    // Kode milik pesanan lain juga ditolak.
    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => pickupCode($other)])
        ->assertUnprocessable()->assertJsonPath('code', 'PICKUP_CODE_INVALID');

    expect($loan->refresh()->status)->toBe(Loan::STATUS_RESERVED);
});

test('staff may skip the code after checking the member account, and it is recorded', function () {
    $loan = placeLoan(makeMember(), [makeBook()]);
    $staff = makeUser('librarian');
    asUser($staff);

    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code_skipped' => true])
        ->assertOk()
        ->assertJsonPath('data.pickup_method', 'account')
        ->assertJsonPath('data.handed_over_by.id', $staff->id);
});

test('the deadline and status checks still come before the code', function () {
    $late = makeLoan(makeMember(), [makeBook()], Loan::STATUS_RESERVED, ['pickup_deadline' => now()->subHour()]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/loans/{$late->id}/handover", ['pickup_code' => pickupCode($late)])
        ->assertStatus(409)->assertJsonPath('code', 'PICKUP_DEADLINE_PASSED');
});

test('loans that are not reserved get no code', function () {
    $loan = makeBorrowedLoan(makeMember(), [makeBook()]);

    expect(pickupCode($loan))->toBeNull();
});
