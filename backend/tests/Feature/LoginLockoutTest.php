<?php

/*
 * Kunci akun bertahap: setiap 5 sandi salah untuk satu email, akun dikunci
 * 1 → 5 → 15 → 30 menit. Waktu dimajukan dengan travel() tanpa menunggu.
 */

const EMAIL = 'budi@omahwacan.test';

beforeEach(function () {
    makeMember(['email' => EMAIL]);
});

function tryLogin(string $password = 'salah', string $email = EMAIL, string $ip = '127.0.0.1')
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->postJson('/api/login', ['email' => $email, 'password' => $password]);
}

/** n sandi salah; percobaan yang mengunci dibiarkan (429). */
function failTimes(int $n, string $email = EMAIL): void
{
    foreach (range(1, $n) as $_) {
        tryLogin('salah', $email);
    }
}

test('the remaining attempt is announced on the fourth wrong password', function () {
    tryLogin()->assertUnprocessable()->assertJsonPath('attempts_left', 4)
        ->assertJsonPath('message', 'Email atau kata sandi salah.');
    failTimes(2);

    tryLogin()->assertUnprocessable()
        ->assertJsonPath('attempts_left', 1)
        ->assertJsonPath('message', 'Email atau kata sandi salah. Sisa 1 percobaan sebelum akun dikunci sementara.');
});

test('the fifth wrong password locks the account for one minute', function () {
    failTimes(4);

    tryLogin()->assertStatus(429)
        ->assertJsonPath('code', 'LOGIN_LOCKED')
        ->assertJsonPath('retry_after', 60);
});

test('while locked even the right password is refused, and it works again afterwards', function () {
    failTimes(5);

    tryLogin('password123')->assertStatus(429)->assertJsonPath('code', 'LOGIN_LOCKED')->assertJsonMissingPath('token');

    $this->travel(61)->seconds();
    tryLogin('password123')->assertOk()->assertJsonStructure(['token']);
});

test('the lock grows 1, 5, 15 and then 30 minutes', function () {
    $expected = [60, 300, 900, 1800, 1800];

    foreach ($expected as $seconds) {
        failTimes(4);
        tryLogin()->assertStatus(429)->assertJsonPath('retry_after', $seconds);
        $this->travel($seconds + 1)->seconds();
    }
});

test('the lock follows the email, not the ip address', function () {
    failTimes(5);

    tryLogin('password123', EMAIL, '10.9.8.7')->assertStatus(429)->assertJsonPath('code', 'LOGIN_LOCKED');
});

test('other accounts are not affected by one locked account', function () {
    makeMember(['email' => 'sari@omahwacan.test']);
    failTimes(5);

    tryLogin('password123', 'sari@omahwacan.test')->assertOk();
});

test('a successful login resets the count', function () {
    failTimes(4);
    tryLogin('password123')->assertOk();

    // Lewati menit ini: lapisan kedua (5 permintaan/menit per email+IP) ikut menghitung login yang berhasil.
    $this->travel(61)->seconds();
    tryLogin()->assertUnprocessable()->assertJsonPath('attempts_left', 4);
});

test('the count is forgotten after an hour without wrong passwords', function () {
    failTimes(4);
    $this->travel(61)->minutes();

    tryLogin()->assertUnprocessable()->assertJsonPath('attempts_left', 4);
});

test('an unknown email is locked the same way, so it does not reveal which emails exist', function () {
    failTimes(4, 'tidak.ada@omahwacan.test');

    tryLogin('salah', 'tidak.ada@omahwacan.test')->assertStatus(429)->assertJsonPath('code', 'LOGIN_LOCKED');
});

test('the email is matched case-insensitively', function () {
    failTimes(5);

    tryLogin('password123', '  BUDI@OmahWacan.TEST ')->assertStatus(429);
});

test('admins are locked too, before the 2fa step', function () {
    makeUser('admin', ['email' => 'admin@omahwacan.test']);
    failTimes(5, 'admin@omahwacan.test');

    tryLogin('password123', 'admin@omahwacan.test')->assertStatus(429)->assertJsonMissingPath('two_factor');
});
