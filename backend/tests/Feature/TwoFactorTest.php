<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/*
 * 2FA admin. Kode 6 digit dihitung di tes dengan library yang sama seperti
 * aplikasi authenticator di HP (Google2FA::getCurrentOtp).
 */

const ADMIN_EMAIL = 'admin@omahwacan.test';

function adminWithTwoFactor(array $recoveryCodes = ['AAAA-BBBB', 'CCCC-DDDD']): array
{
    $secret = app(Google2FA::class)->generateSecretKey(32);
    $admin = makeUser('admin', ['email' => ADMIN_EMAIL]);
    $admin->forceFill([
        'two_factor_secret' => $secret,
        'two_factor_confirmed_at' => now(),
        'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $recoveryCodes),
    ])->save();

    return [$admin, $secret];
}

function otp(string $secret): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}

function adminLogin(): array
{
    return test()->postJson('/api/login', ['email' => ADMIN_EMAIL, 'password' => 'password123'])
        ->assertOk()
        ->assertJsonMissingPath('token')
        ->json('two_factor');
}

test('an admin with the right password gets a ticket, not a token', function () {
    adminWithTwoFactor();

    $step = adminLogin();

    expect($step['mode'])->toBe('challenge')
        ->and($step['ticket'])->toHaveLength(64)
        ->and(User::where('email', ADMIN_EMAIL)->first()->tokens()->count())->toBe(0);
});

test('librarians and members still log in directly without 2fa', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
    makeMember(['email' => 'budi@omahwacan.test']);

    $this->postJson('/api/login', ['email' => 'petugas@omahwacan.test', 'password' => 'password123'])
        ->assertOk()->assertJsonStructure(['token'])->assertJsonMissingPath('two_factor');
    $this->postJson('/api/login', ['email' => 'budi@omahwacan.test', 'password' => 'password123'])
        ->assertOk()->assertJsonStructure(['token'])->assertJsonMissingPath('two_factor');
});

test('a wrong password never reaches the 2fa step', function () {
    adminWithTwoFactor();

    $this->postJson('/api/login', ['email' => ADMIN_EMAIL, 'password' => 'salah123'])
        ->assertUnprocessable()->assertJsonMissingPath('two_factor');
});

test('the right code exchanges the ticket for a token that opens the admin panel', function () {
    [, $secret] = adminWithTwoFactor();
    $ticket = adminLogin()['ticket'];

    $token = $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => otp($secret)])
        ->assertOk()
        ->assertJsonPath('user.role', 'admin')
        ->json('token');

    $this->withToken($token)->getJson('/api/librarians')->assertOk();
});

test('a wrong code is refused and counts down the attempts', function () {
    [, $secret] = adminWithTwoFactor();
    $ticket = adminLogin()['ticket'];
    $wrong = otp($secret) === '000000' ? '111111' : '000000';

    $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => $wrong])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'TWO_FACTOR_CODE_INVALID')
        ->assertJsonPath('attempts_left', 4)
        ->assertJsonMissingPath('token');
});

test('after five wrong codes the ticket is gone and the admin must log in again', function () {
    [, $secret] = adminWithTwoFactor();
    $ticket = adminLogin()['ticket'];
    $wrong = otp($secret) === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $_) {
        $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => $wrong])->assertUnprocessable();
    }
    $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => $wrong])
        ->assertStatus(429)->assertJsonPath('code', 'TWO_FACTOR_TOO_MANY_ATTEMPTS');

    // Kode benar pun tidak berguna lagi dengan tiket itu.
    $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => otp($secret)])
        ->assertUnprocessable()->assertJsonPath('code', 'TWO_FACTOR_TICKET_EXPIRED');
});

test('a ticket can be used only once and expires after ten minutes', function () {
    [, $secret] = adminWithTwoFactor();

    $ticket = adminLogin()['ticket'];
    $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => otp($secret)])->assertOk();
    $this->postJson('/api/two-factor/challenge', ['ticket' => $ticket, 'code' => otp($secret)])
        ->assertJsonPath('code', 'TWO_FACTOR_TICKET_EXPIRED');

    $late = adminLogin()['ticket'];
    $this->travel(11)->minutes();
    $this->postJson('/api/two-factor/challenge', ['ticket' => $late, 'code' => '123456'])
        ->assertJsonPath('code', 'TWO_FACTOR_TICKET_EXPIRED');
});

test('the same code cannot be used for a second login (replay)', function () {
    [, $secret] = adminWithTwoFactor();
    $code = otp($secret);

    $this->postJson('/api/two-factor/challenge', ['ticket' => adminLogin()['ticket'], 'code' => $code])->assertOk();

    // Logout lalu login lagi dalam 30 detik yang sama: kode lama ditolak, harus menunggu kode berikutnya.
    $this->postJson('/api/two-factor/challenge', ['ticket' => adminLogin()['ticket'], 'code' => $code])
        ->assertUnprocessable()->assertJsonPath('code', 'TWO_FACTOR_CODE_INVALID');
});

test('a recovery code works once, in any spelling', function () {
    adminWithTwoFactor(['AAAA-BBBB', 'CCCC-DDDD']);

    $this->postJson('/api/two-factor/challenge', ['ticket' => adminLogin()['ticket'], 'recovery_code' => ' aaaa bbbb '])
        ->assertOk()->assertJsonStructure(['token'])->assertJsonPath('recovery_codes_left', 1);

    $this->postJson('/api/two-factor/challenge', ['ticket' => adminLogin()['ticket'], 'recovery_code' => 'AAAA-BBBB'])
        ->assertUnprocessable()->assertJsonPath('code', 'TWO_FACTOR_CODE_INVALID');
});

test('a ticket without code or recovery code is a validation error', function () {
    adminWithTwoFactor();

    $this->postJson('/api/two-factor/challenge', ['ticket' => adminLogin()['ticket']])
        ->assertUnprocessable()->assertJsonValidationErrors(['code']);
});

test('first login: an admin without 2fa must activate it before getting a token', function () {
    $admin = makeUser('admin', ['email' => ADMIN_EMAIL]);

    $step = adminLogin();
    expect($step['mode'])->toBe('setup');

    // Belum aktif: tidak bisa langsung "challenge".
    $this->postJson('/api/two-factor/challenge', ['ticket' => $step['ticket'], 'code' => '123456'])
        ->assertJsonPath('code', 'TWO_FACTOR_NOT_ENABLED');

    $setup = $this->postJson('/api/two-factor/setup', ['ticket' => $step['ticket']])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->json('data');

    expect($setup['qr'])->toStartWith('data:image/svg+xml;base64,')
        ->and($setup['issuer'])->toBe('Omah Wacan')
        ->and($setup['account'])->toBe(ADMIN_EMAIL);

    // Memuat ulang langkah aktivasi memberi kunci yang sama.
    $again = $this->postJson('/api/two-factor/setup', ['ticket' => $step['ticket']])->json('data');
    expect($again['secret'])->toBe($setup['secret']);

    $secret = str_replace(' ', '', $setup['secret']);
    // Kunci belum tersimpan di akun sebelum dikonfirmasi.
    expect($admin->fresh()->hasTwoFactorEnabled())->toBeFalse();

    $res = $this->postJson('/api/two-factor/setup/confirm', ['ticket' => $step['ticket'], 'code' => otp($secret)])
        ->assertOk()
        ->assertJsonStructure(['token', 'user', 'recovery_codes']);

    expect($res->json('recovery_codes'))->toHaveCount(8)
        ->each->toMatch('/^[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/');

    $admin->refresh();
    expect($admin->hasTwoFactorEnabled())->toBeTrue()
        ->and($admin->two_factor_secret)->toBe($secret);

    // Login berikutnya: langsung diminta kode.
    expect(adminLogin()['mode'])->toBe('challenge');
});

test('activation is refused with a wrong first code', function () {
    makeUser('admin', ['email' => ADMIN_EMAIL]);
    $ticket = adminLogin()['ticket'];
    $secret = str_replace(' ', '', $this->postJson('/api/two-factor/setup', ['ticket' => $ticket])->json('data.secret'));
    $wrong = otp($secret) === '000000' ? '111111' : '000000';

    $this->postJson('/api/two-factor/setup/confirm', ['ticket' => $ticket, 'code' => $wrong])
        ->assertUnprocessable()->assertJsonPath('code', 'TWO_FACTOR_CODE_INVALID');

    expect(User::where('email', ADMIN_EMAIL)->first()->hasTwoFactorEnabled())->toBeFalse();
});

test('the secret and recovery codes are stored encrypted and never sent in user data', function () {
    [$admin, $secret] = adminWithTwoFactor();

    $raw = DB::table('users')->where('id', $admin->id)->first();
    expect($raw->two_factor_secret)->not->toContain($secret)
        ->and($raw->two_factor_recovery_codes)->not->toContain('AAAA');

    asUser($admin);
    $me = $this->getJson('/api/me')->assertOk()->json();
    expect(json_encode($me))->not->toContain('two_factor_secret')->not->toContain('recovery');
});

test('the reset command turns 2fa off and ends every session', function () {
    [$admin] = adminWithTwoFactor();
    $admin->createToken('api');

    $this->artisan('two-factor:reset', ['email' => ADMIN_EMAIL])
        ->expectsConfirmation('Matikan 2FA '.ADMIN_EMAIL.' dan keluarkan dari semua sesi?', 'yes')
        ->assertSuccessful();

    $admin->refresh();
    expect($admin->hasTwoFactorEnabled())->toBeFalse()
        ->and($admin->tokens()->count())->toBe(0)
        ->and(adminLogin()['mode'])->toBe('setup');
});

test('a made-up ticket is refused', function () {
    $this->postJson('/api/two-factor/challenge', ['ticket' => str_repeat('a', 64), 'code' => '123456'])
        ->assertUnprocessable()->assertJsonPath('code', 'TWO_FACTOR_TICKET_EXPIRED');
});
