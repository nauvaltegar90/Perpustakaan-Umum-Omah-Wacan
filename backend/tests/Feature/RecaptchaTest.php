<?php

use App\Models\Member;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
 * Google tidak pernah dihubungi sungguhan di tes: jawaban siteverify dipalsukan
 * dengan Http::fake(), jadi tes tetap cepat dan berjalan tanpa internet.
 */
const SITEVERIFY = 'https://www.google.com/recaptcha/api/siteverify';

beforeEach(function () {
    config([
        'captcha.enabled' => true,
        'captcha.driver' => 'recaptcha',
        'captcha.recaptcha.secret' => 'rahasia-uji',
        'captcha.recaptcha.hostnames' => ['localhost', '127.0.0.1'],
    ]);
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
});

function googleSays(array $body, int $status = 200): void
{
    Http::fake([SITEVERIFY => Http::response($body, $status)]);
}

function loginWith(string $token)
{
    return test()->postJson('/api/login', [
        'email' => 'petugas@omahwacan.test', 'password' => 'password123', 'captcha_answer' => $token,
    ]);
}

test('the captcha endpoint tells the browser to show the recaptcha checkbox', function () {
    $this->getJson('/api/captcha')->assertOk()->assertExactJson(['data' => ['driver' => 'recaptcha']]);
});

test('a token that google accepts lets the login through, and the secret and ip are sent', function () {
    googleSays(['success' => true, 'hostname' => 'localhost']);

    loginWith('token-dari-centang')->assertOk()->assertJsonStructure(['token']);

    Http::assertSent(fn (Request $r) => $r->url() === SITEVERIFY
        && $r['secret'] === 'rahasia-uji'
        && $r['response'] === 'token-dari-centang'
        && $r['remoteip'] === '127.0.0.1');
});

test('a token that google rejects (wrong, expired or reused) is refused before the password', function () {
    googleSays(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);

    loginWith('token-lama')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['captcha_answer'])
        ->assertJsonMissing(['token']);
});

test('without ticking the box the login is refused and google is not asked', function () {
    Http::fake();

    $this->postJson('/api/login', ['email' => 'petugas@omahwacan.test', 'password' => 'password123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['captcha_answer'])
        ->assertJsonMissingValidationErrors(['captcha_id']);

    Http::assertNothingSent();
});

test('a token solved on another website is refused', function () {
    googleSays(['success' => true, 'hostname' => 'situs-lain.example']);

    loginWith('token-curian')->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
});

test('if google cannot be reached the login is refused with a clear message', function () {
    Http::fake([SITEVERIFY => fn () => throw new ConnectionException('offline')]);

    $message = loginWith('token')->assertUnprocessable()->json('errors.captcha_answer.0');
    expect($message)->toContain('tidak bisa dihubungi');
});

test('a missing secret key refuses every login instead of letting it through', function () {
    config(['captcha.recaptcha.secret' => null]);
    Http::fake();

    loginWith('token')->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
    Http::assertNothingSent();
});

test('self registration also needs the recaptcha', function () {
    $payload = array_merge(memberPayload(), ['identity_type' => 'ktp', 'identity_confirmed' => true]);

    Http::fake([SITEVERIFY => Http::sequence()
        ->push(['success' => false])
        ->push(['success' => true, 'hostname' => 'localhost'])]);

    $this->postJson('/api/register', [...$payload, 'captcha_answer' => 'x'])->assertUnprocessable();
    expect(Member::count())->toBe(0);

    $this->postJson('/api/register', [...$payload, 'captcha_answer' => 'y'])->assertCreated();
    expect(Member::count())->toBe(1);
});
