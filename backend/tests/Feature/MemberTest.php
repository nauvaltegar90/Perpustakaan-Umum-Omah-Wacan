<?php

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;

test('S-17a-b staff registers a member and the email is unique ignoring case', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/members', memberPayload())
        ->assertCreated()
        ->assertJsonPath('data.email', 'rina@omahwacan.test')
        ->assertJsonPath('data.status', 'active');

    expect(Member::firstOrFail()->member_number)->toMatch('/^AGT-\d{4}$/');

    $this->postJson('/api/members', memberPayload(['name' => 'Rina Dua']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('S-17c a newly registered member can log in', function () {
    asUser(makeUser('librarian'));
    $this->postJson('/api/members', memberPayload())->assertCreated();

    $this->postJson('/api/login', ['email' => 'rina@omahwacan.test', 'password' => 'sandiRina123'])
        ->assertOk()
        ->assertJsonStructure(['token']);
});

test('BR-47 a weak password or a bad phone number is rejected', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/members', memberPayload([
        'password' => 'abc', 'password_confirmation' => 'abc', 'phone' => 'abc',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password', 'phone']);
});

test('S-18a a member with an active loan cannot be deactivated', function () {
    $member = makeMember();
    makeBorrowedLoan($member, [makeBook()]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/members/{$member->id}/deactivate")
        ->assertStatus(409)
        ->assertJsonPath('code', 'MEMBER_HAS_ACTIVE_LOANS');

    expect($member->refresh()->status)->toBe('active');
});

test('S-18b-c deactivation revokes tokens and blocks login and ordering', function () {
    $member = makeMember(['email' => 'dewi@omahwacan.test']);
    $member->user->createToken('test');
    makeLoan($member, [makeBook()], Loan::STATUS_RETURNED);
    asUser(makeUser('librarian'));

    $this->putJson("/api/members/{$member->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.status', 'inactive');

    expect($member->user->tokens()->count())->toBe(0);

    $this->postJson('/api/login', ['email' => 'dewi@omahwacan.test', 'password' => 'password123'])
        ->assertForbidden()
        ->assertJsonPath('code', 'ACCOUNT_INACTIVE');

    asUser($member->refresh()->user);
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])
        ->assertForbidden()
        ->assertJsonPath('code', 'ACCOUNT_INACTIVE');
});

test('BR-49 a deactivated member can be activated again', function () {
    $member = makeMember([], ['status' => 'inactive']);
    asUser(makeUser('librarian'));

    $this->putJson("/api/members/{$member->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.status', 'active');
});

test('resetting the password revokes old tokens and the new password works', function () {
    $member = makeMember(['email' => 'budi@omahwacan.test']);
    $member->user->createToken('test');
    asUser(makeUser('librarian'));

    $this->putJson("/api/members/{$member->id}/password", [
        'password' => 'sandiBaru456', 'password_confirmation' => 'sandiBaru456',
    ])->assertOk();

    expect($member->user->tokens()->count())->toBe(0);
    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'sandiBaru456'])->assertOk();
});

test('BR-50 a member with loans cannot be deleted but one without can', function () {
    $withHistory = makeMember();
    makeLoan($withHistory, [makeBook()], Loan::STATUS_RETURNED);
    $clean = makeMember();
    asUser(makeUser('librarian'));

    $this->deleteJson("/api/members/{$withHistory->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'IN_USE');

    $this->deleteJson("/api/members/{$clean->id}")->assertOk();
    expect(User::find($clean->user_id))->toBeNull();
});

test('the member list filters by search and status and exposes active_books', function () {
    $budi = makeMember(['name' => 'Budi Santoso']);
    makeMember(['name' => 'Sari Wulandari'], ['status' => 'inactive']);
    makeBorrowedLoan($budi, [makeBook()]);
    asUser(makeUser('librarian'));

    $this->getJson('/api/members?search=budi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.active_books', 1);

    $this->getJson('/api/members?status=inactive')->assertOk()->assertJsonCount(1, 'data');
});

test('S-16 only an admin manages librarian accounts and the role is always librarian', function () {
    asUser(makeUser('admin'));

    $this->postJson('/api/librarians', [
        'name' => 'Petugas Baru', 'email' => 'baru@omahwacan.test',
        'password' => 'petugas123', 'password_confirmation' => 'petugas123', 'role' => 'admin',
    ])
        ->assertCreated()
        ->assertJsonPath('data.role', 'librarian');
});
