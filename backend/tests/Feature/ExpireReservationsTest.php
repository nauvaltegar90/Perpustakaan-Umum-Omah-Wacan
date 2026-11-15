<?php

use App\Models\Loan;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-18 23:00:00'));
});

test('S-14 only reserved loans past the pickup deadline expire and their stock returns', function () {
    $overdueBook = makeBook(['total_copies' => 5, 'available_copies' => 4]);
    $overdue = makeLoan(makeMember(), [$overdueBook], Loan::STATUS_RESERVED, [
        'pickup_deadline' => now()->subHour(),
    ]);
    $future = makeLoan(makeMember(), [makeBook(['total_copies' => 5, 'available_copies' => 4])], Loan::STATUS_RESERVED, [
        'pickup_deadline' => now()->addDay(),
    ]);
    $borrowed = makeLoan(makeMember(), [makeBook()], Loan::STATUS_BORROWED, [
        'borrowed_at' => today(),
        'due_date' => today()->addDays(7),
        'pickup_deadline' => now()->subDay(),
    ]);

    $this->artisan('reservations:expire')
        ->expectsOutput('1 reservations expired.')
        ->assertSuccessful();

    expect($overdue->refresh()->status)->toBe('expired')
        ->and($overdueBook->refresh()->available_copies)->toBe(5)
        ->and($future->refresh()->status)->toBe('reserved')
        ->and($borrowed->refresh()->status)->toBe('borrowed');
});

test('S-14 every title of an expired order gets its copy back', function () {
    $a = makeBook(['total_copies' => 3, 'available_copies' => 2]);
    $b = makeBook(['total_copies' => 3, 'available_copies' => 2]);
    makeLoan(makeMember(), [$a, $b], Loan::STATUS_RESERVED, ['pickup_deadline' => now()->subMinute()]);

    $this->artisan('reservations:expire')->expectsOutput('1 reservations expired.');

    expect($a->refresh()->available_copies)->toBe(3)
        ->and($b->refresh()->available_copies)->toBe(3);
});

test('S-14 running the command again releases nothing twice', function () {
    $book = makeBook(['total_copies' => 5, 'available_copies' => 4]);
    makeLoan(makeMember(), [$book], Loan::STATUS_RESERVED, ['pickup_deadline' => now()->subHour()]);

    $this->artisan('reservations:expire')->expectsOutput('1 reservations expired.');
    $this->artisan('reservations:expire')->expectsOutput('0 reservations expired.');

    expect($book->refresh()->available_copies)->toBe(5);
});

test('BR-38 a loan that is no longer reserved is skipped and its stock is not released again', function () {
    $member = makeMember();
    $book = makeBook(['total_copies' => 5, 'available_copies' => 4]);
    $loan = makeLoan($member, [$book], Loan::STATUS_RESERVED, ['pickup_deadline' => now()->subHour()]);

    // dibatalkan anggota sebelum scheduler berjalan: stok kembali sekali
    asUser($member->user);
    $this->putJson("/api/loans/{$loan->id}/cancel")->assertOk();

    $this->artisan('reservations:expire')->expectsOutput('0 reservations expired.');

    expect($loan->refresh()->status)->toBe('cancelled')
        ->and($book->refresh()->available_copies)->toBe(5);
});
