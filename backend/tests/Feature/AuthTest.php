<?php

use Laravel\Sanctum\PersonalAccessToken;

test('S-17c login succeeds and returns a token and the user', function () {
    makeMember(['email' => 'budi@omahwacan.test']);

    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'password123'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role', 'member']])
        ->assertJsonPath('user.role', 'member');
});

test('BR-44 login trims and lowercases the email', function () {
    makeMember(['email' => 'budi@omahwacan.test']);

    $this->postJson('/api/login', ['email' => '  BUDI@OmahWacan.TEST ', 'password' => 'password123'])
        ->assertOk()
        ->assertJsonStructure(['token']);
});

test('login with a wrong password or unknown email is rejected with 422', function () {
    makeMember(['email' => 'budi@omahwacan.test']);

    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'salah-sekali'])
        ->assertUnprocessable()
        ->assertJsonMissingPath('token');

    $this->postJson('/api/login', ['email' => 'tidak.ada@omahwacan.test', 'password' => 'password123'])
        ->assertUnprocessable();
});

test('S-18c an inactive member cannot log in', function () {
    makeMember(['email' => 'dewi@omahwacan.test'], ['status' => 'inactive']);

    $this->postJson('/api/login', ['email' => 'dewi@omahwacan.test', 'password' => 'password123'])
        ->assertForbidden()
        ->assertJsonPath('code', 'ACCOUNT_INACTIVE');
});

test('the fifth wrong password locks the account with 429', function () {
    makeMember(['email' => 'budi@omahwacan.test']);

    foreach (range(1, 4) as $attempt) {
        $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'salah'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'salah'])
        ->assertStatus(429)->assertJsonPath('code', 'LOGIN_LOCKED');
});

test('logout deletes only the token in use', function () {
    makeMember(['email' => 'budi@omahwacan.test']);

    $token = $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'password123'])
        ->json('token');
    expect(PersonalAccessToken::count())->toBe(1);

    $this->withToken($token)->postJson('/api/logout')->assertOk();

    expect(PersonalAccessToken::count())->toBe(0);
});

test('S-16e /me without a token is rejected with 401', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

test('/me returns the logged in user with the member data', function () {
    $member = makeMember();
    asUser($member->user);

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.role', 'member')
        ->assertJsonPath('data.member.member_number', $member->member_number);
});

test('change password requires the current password and a strong new one', function () {
    $member = makeMember(['email' => 'budi@omahwacan.test']);
    asUser($member->user);

    $this->putJson('/api/me/password', [
        'current_password' => 'salah',
        'new_password' => 'sandiBaru456',
        'new_password_confirmation' => 'sandiBaru456',
    ])->assertUnprocessable();

    $this->putJson('/api/me/password', [
        'current_password' => 'password123',
        'new_password' => 'tanpaangka',
        'new_password_confirmation' => 'tanpaangka',
    ])->assertUnprocessable();

    $this->putJson('/api/me/password', [
        'current_password' => 'password123',
        'new_password' => 'sandiBaru456',
        'new_password_confirmation' => 'sandiBaru456',
    ])->assertOk();

    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'sandiBaru456'])->assertOk();
    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'password123'])->assertUnprocessable();
});

test('only a member can update the own profile', function () {
    $member = makeMember();

    asUser($member->user);
    $this->putJson('/api/me/profile', ['phone' => '0812 3456 7890', 'address' => 'Jl. Baru No. 1'])
        ->assertOk();
    expect($member->refresh()->phone)->toBe('0812 3456 7890');

    asUser(makeUser('librarian'));
    $this->putJson('/api/me/profile', ['phone' => '0812', 'address' => 'x'])->assertForbidden();
});
