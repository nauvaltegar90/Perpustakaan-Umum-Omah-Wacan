<?php

use App\Models\Member;
use App\Services\CaptchaService;
use Illuminate\Support\Facades\Cache;

// Soal hitung bergambar (driver cadangan). reCAPTCHA diuji di RecaptchaTest.
beforeEach(function () {
    config(['captcha.enabled' => true, 'captcha.driver' => 'math']);
});

/** Ambil soal lewat API, lalu intip jawabannya dari cache server (hanya bisa di tes). */
function solveCaptcha($test): array
{
    $data = $test->getJson('/api/captcha')->assertOk()->json('data');

    return [
        'captcha_id' => $data['captcha_id'],
        'captcha_answer' => Cache::get('captcha:'.$data['captcha_id']),
    ];
}

test('a captcha is an svg image drawn with lines and never contains the answer as text', function () {
    $response = $this->getJson('/api/captcha')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonStructure(['data' => ['captcha_id', 'image', 'expires_in']]);

    $image = $response->json('data.image');
    expect($image)->toStartWith('data:image/svg+xml;base64,');

    $svg = base64_decode(substr($image, strlen('data:image/svg+xml;base64,')));
    expect($svg)->toContain('<svg')->not->toContain('<text');
    expect($response->json())->not->toHaveKey('data.answer');
});

test('login succeeds with the right answer', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);

    $this->postJson('/api/login', [
        'email' => 'petugas@omahwacan.test', 'password' => 'password123', ...solveCaptcha($this),
    ])->assertOk()->assertJsonStructure(['token']);
});

test('login is refused with a wrong, empty or unknown captcha before the password is checked', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
    $base = ['email' => 'petugas@omahwacan.test', 'password' => 'password123'];

    $c = solveCaptcha($this);
    $this->postJson('/api/login', [...$base, 'captcha_id' => $c['captcha_id'], 'captcha_answer' => '999'])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer'])->assertJsonMissing(['token']);

    $this->postJson('/api/login', [...$base, 'captcha_id' => solveCaptcha($this)['captcha_id'], 'captcha_answer' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);

    $this->postJson('/api/login', $base)
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_id', 'captcha_answer']);

    $this->postJson('/api/login', [...$base, 'captcha_id' => 'bukan-uuid', 'captcha_answer' => '5'])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
});

test('a captcha can be used only once, even after a wrong answer', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
    $c = solveCaptcha($this);

    $this->postJson('/api/login', ['email' => 'petugas@omahwacan.test', 'password' => 'salah123', ...$c])
        ->assertUnprocessable()->assertJsonMissingValidationErrors(['captcha_answer']);

    // Soal yang sama, kali ini dengan sandi benar: sudah hangus.
    $this->postJson('/api/login', ['email' => 'petugas@omahwacan.test', 'password' => 'password123', ...$c])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
});

test('a captcha expires after five minutes', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
    $c = solveCaptcha($this);

    $this->travel(6)->minutes();

    $this->postJson('/api/login', ['email' => 'petugas@omahwacan.test', 'password' => 'password123', ...$c])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
});

test('a numeric answer sent as a number is accepted', function () {
    makeUser('librarian', ['email' => 'petugas@omahwacan.test']);
    $c = solveCaptcha($this);

    $this->postJson('/api/login', [
        'email' => 'petugas@omahwacan.test', 'password' => 'password123',
        'captcha_id' => $c['captcha_id'], 'captcha_answer' => (int) $c['captcha_answer'],
    ])->assertOk();
});

test('self registration needs a correct captcha', function () {
    $payload = array_merge(memberPayload(), ['identity_type' => 'ktp', 'identity_confirmed' => true]);

    $this->postJson('/api/register', [...$payload, 'captcha_id' => solveCaptcha($this)['captcha_id'], 'captcha_answer' => '999'])
        ->assertUnprocessable()->assertJsonValidationErrors(['captcha_answer']);
    expect(Member::count())->toBe(0);

    $this->postJson('/api/register', [...$payload, ...solveCaptcha($this)])->assertCreated();
    expect(Member::count())->toBe(1);
});

test('staff registering a member in the panel is not asked for a captcha', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/members', memberPayload())->assertCreated();
});

test('the answer is the result of the drawn sum or difference', function () {
    $service = app(CaptchaService::class);

    foreach (range(1, 30) as $_) {
        $id = $service->generate()['captcha_id'];
        $answer = (int) Cache::get('captcha:'.$id);
        expect($answer)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(29);
    }
});
