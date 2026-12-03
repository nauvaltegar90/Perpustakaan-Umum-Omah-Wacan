<?php

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;

function registerPayload(array $overrides = []): array
{
    return array_merge(memberPayload(), [
        'identity_type' => 'student_card',
        'identity_confirmed' => true,
    ], $overrides);
}

test('a visitor registers, is logged in at once and the account is active but unverified', function () {
    $response = $this->postJson('/api/register', registerPayload())
        ->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['member' => ['member_number']]])
        ->assertJsonPath('user.role', 'member')
        ->assertJsonPath('user.email', 'rina@omahwacan.test')
        ->assertJsonPath('user.member.status', 'active')
        ->assertJsonPath('user.member.identity_type', 'student_card')
        ->assertJsonPath('user.member.identity_verified', false);

    expect($response->json('user.member.member_number'))->toMatch('/^AGT-\d{4}$/');

    $this->withToken($response->json('token'))->getJson('/api/me')->assertOk();
    $this->postJson('/api/login', ['email' => 'rina@omahwacan.test', 'password' => 'sandiRina123'])
        ->assertOk();
});

test('the role cannot be chosen by the visitor', function () {
    $this->postJson('/api/register', registerPayload(['role' => 'admin']))
        ->assertCreated()
        ->assertJsonPath('user.role', 'member');

    expect(User::where('role', 'admin')->exists())->toBeFalse();
});

test('phone, identity card and the identity statement are required', function () {
    $this->postJson('/api/register', registerPayload([
        'phone' => '', 'identity_type' => 'nik', 'identity_confirmed' => false,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone', 'identity_type', 'identity_confirmed']);

    $this->postJson('/api/register', registerPayload(['phone' => '0812']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone']);

    expect(Member::count())->toBe(0);
});

test('an email that is already registered is rejected ignoring case', function () {
    makeMember(['email' => 'rina@omahwacan.test']);

    $this->postJson('/api/register', registerPayload(['email' => 'RINA@omahwacan.test']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('registration is rate limited per IP', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/register', registerPayload(['email' => "orang{$i}@omahwacan.test"]))
            ->assertCreated();
    }

    $this->postJson('/api/register', registerPayload(['email' => 'orang6@omahwacan.test']))
        ->assertStatus(429);
});

test('an unverified member may order but the books are not handed over without an identity check', function () {
    $member = makeMember([], ['identity_verified_at' => null, 'identity_type' => 'ktp']);
    $loan = placeLoan($member, [makeBook()]);
    $code = pickupCode($loan);
    $staff = makeUser('librarian');
    asUser($staff);

    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => $code])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'IDENTITY_CHECK_REQUIRED');

    $this->putJson("/api/loans/{$loan->id}/handover", ['pickup_code' => $code, 'identity_type' => 'ktp'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['identity_checked']);

    expect($loan->refresh()->status)->toBe(Loan::STATUS_RESERVED);

    $this->putJson("/api/loans/{$loan->id}/handover", [
        'pickup_code' => $code, 'identity_type' => 'kia', 'identity_checked' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'borrowed')
        ->assertJsonPath('data.member.identity_verified', true);

    $member->refresh();
    expect($member->identity_type)->toBe('kia')
        ->and($member->identity_verified_at)->not->toBeNull()
        ->and($member->identity_verified_by)->toBe($staff->id);
});

test('after the first check later handovers need no identity check', function () {
    $member = makeMember();
    $loan = placeLoan($member, [makeBook()]);

    handOver($loan);

    expect($loan->refresh()->status)->toBe(Loan::STATUS_BORROWED);
});

test('staff can verify an identity at the desk without an order, only once', function () {
    $member = makeMember([], ['identity_verified_at' => null]);
    asUser(makeUser('librarian'));

    $this->getJson('/api/members?identity=unverified')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.identity_verified', false);

    $this->putJson("/api/members/{$member->id}/verify-identity", ['identity_type' => 'other'])
        ->assertOk()
        ->assertJsonPath('data.identity_verified', true)
        ->assertJsonPath('data.identity_type', 'other');

    $this->putJson("/api/members/{$member->id}/verify-identity", ['identity_type' => 'ktp'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'IDENTITY_ALREADY_VERIFIED');

    $this->getJson('/api/members?identity=unverified')->assertOk()->assertJsonCount(0, 'data');
});

test('a member cannot verify their own identity', function () {
    $member = makeMember([], ['identity_verified_at' => null]);
    asUser($member->user);

    $this->putJson("/api/members/{$member->id}/verify-identity", ['identity_type' => 'ktp'])
        ->assertForbidden();
});

test('a member registered by staff is verified immediately with the card type', function () {
    $staff = makeUser('librarian');
    asUser($staff);

    $this->postJson('/api/members', memberPayload(['identity_type' => 'kia']))
        ->assertCreated()
        ->assertJsonPath('data.identity_verified', true)
        ->assertJsonPath('data.identity_type', 'kia');

    expect(Member::firstOrFail()->identity_verified_by)->toBe($staff->id);

    $this->postJson('/api/members', memberPayload(['email' => 'lain@omahwacan.test', 'identity_type' => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['identity_type']);
});
