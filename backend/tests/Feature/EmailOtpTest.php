<?php

use App\Mail\EmailVerificationCode;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/*
 * OTP verifikasi email untuk daftar mandiri. Mail::fake(): tidak ada email
 * yang benar-benar dikirim; kodenya dibaca dari email palsu yang "terkirim".
 */

beforeEach(function () {
    Mail::fake();
});

function selfRegister(string $email = 'rina@omahwacan.test'): array
{
    $res = test()->postJson('/api/register', array_merge(memberPayload(['email' => $email]), [
        'identity_type' => 'ktp', 'identity_confirmed' => true,
    ]))->assertCreated();

    $user = User::where('email', $email)->firstOrFail();
    test()->withToken($res->json('token'));

    return [$user, $res];
}

/** Kode dari email terakhir yang "terkirim" ke pengguna ini. */
function lastCode(User $user): string
{
    $code = null;
    Mail::assertSent(EmailVerificationCode::class, function ($mail) use ($user, &$code) {
        if ($mail->hasTo($user->email)) {
            $code = $mail->code;
        }

        return true;
    });

    return $code;
}

function wrongCode(string $right): string
{
    return $right === '000000' ? '111111' : '000000';
}

test('registering sends a 6 digit code by email and the account starts unverified', function () {
    [$user, $res] = selfRegister();

    $res->assertJsonPath('user.email_verified', false)
        ->assertJsonPath('email_verification.sent', true)
        ->assertJsonPath('email_verification.resend_after', 60);

    Mail::assertSent(EmailVerificationCode::class, fn ($m) => $m->hasTo('rina@omahwacan.test')
        && preg_match('/^\d{6}$/', $m->code)
        && str_starts_with($m->envelope()->subject, $m->code));

    expect($user->hasVerifiedEmail())->toBeFalse();
});

test('the code is stored only as a hash', function () {
    [$user] = selfRegister();
    $code = lastCode($user);

    expect(json_encode(Cache::get('email-otp:'.$user->id)))->not->toContain($code);
});

test('an unverified member cannot use the member area', function () {
    selfRegister();

    $this->getJson('/api/my/loans')->assertForbidden()->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');
    $this->postJson('/api/loans', ['book_ids' => [makeBook()->id]])->assertForbidden()
        ->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');
    $this->putJson('/api/me/profile', ['phone' => '081234567890'])->assertForbidden();

    // Data akun sendiri tetap bisa dibaca (untuk halaman verifikasi).
    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email_verified', false);
});

test('the right code verifies the email and opens the member area', function () {
    [$user] = selfRegister();

    $this->postJson('/api/email/verification/verify', ['code' => lastCode($user)])
        ->assertOk()->assertJsonPath('data.email_verified', true);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->getJson('/api/my/loans')->assertOk();
});

test('a wrong code is refused and counts down; after five the code is dead', function () {
    [$user] = selfRegister();
    $code = lastCode($user);

    $this->postJson('/api/email/verification/verify', ['code' => wrongCode($code)])
        ->assertUnprocessable()->assertJsonPath('code', 'OTP_INVALID')->assertJsonPath('attempts_left', 4);

    foreach (range(1, 3) as $_) {
        $this->postJson('/api/email/verification/verify', ['code' => wrongCode($code)]);
    }
    $this->postJson('/api/email/verification/verify', ['code' => wrongCode($code)])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_TOO_MANY_ATTEMPTS');

    // Kode benar pun sudah tidak diterima: harus minta kode baru.
    $this->postJson('/api/email/verification/verify', ['code' => $code])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_TOO_MANY_ATTEMPTS');
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the code expires after ten minutes', function () {
    [$user] = selfRegister();
    $code = lastCode($user);

    $this->travel(11)->minutes();

    $this->postJson('/api/email/verification/verify', ['code' => $code])
        ->assertUnprocessable()->assertJsonPath('code', 'OTP_EXPIRED');
});

test('wrong guesses do not extend the ten minutes', function () {
    [$user] = selfRegister();
    $code = lastCode($user);

    $this->travel(9)->minutes();
    $this->postJson('/api/email/verification/verify', ['code' => wrongCode($code)])->assertUnprocessable();
    $this->travel(2)->minutes();

    $this->postJson('/api/email/verification/verify', ['code' => $code])->assertJsonPath('code', 'OTP_EXPIRED');
});

test('resending waits 60 seconds and replaces the old code', function () {
    [$user] = selfRegister();
    $old = lastCode($user);

    $this->postJson('/api/email/verification/send')
        ->assertStatus(429)->assertJsonPath('code', 'OTP_RESEND_WAIT')->assertJsonPath('retry_after', 60);

    $this->travel(61)->seconds();
    $this->postJson('/api/email/verification/send')->assertOk()->assertJsonPath('resend_after', 60);
    Mail::assertSent(EmailVerificationCode::class, 2);

    $new = lastCode($user);
    if ($new !== $old) {
        $this->postJson('/api/email/verification/verify', ['code' => $old])->assertJsonPath('code', 'OTP_INVALID');
    }
    $this->postJson('/api/email/verification/verify', ['code' => $new])->assertOk();
});

test('at most five codes per hour', function () {
    selfRegister();

    foreach (range(1, 4) as $_) {
        $this->travel(61)->seconds();
        $this->postJson('/api/email/verification/send')->assertOk();
    }
    $this->travel(61)->seconds();
    $this->postJson('/api/email/verification/send')->assertStatus(429)->assertJsonPath('code', 'OTP_RESEND_WAIT');

    Mail::assertSent(EmailVerificationCode::class, 5);
});

test('if the email cannot be sent the account is still created and the user is told', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));

    $this->postJson('/api/register', array_merge(memberPayload(), ['identity_type' => 'ktp', 'identity_confirmed' => true]))
        ->assertCreated()
        ->assertJsonPath('email_verification.sent', false);

    expect(Member::count())->toBe(1);
});

test('existing accounts, staff and members registered by staff need no code', function () {
    $librarian = makeUser('librarian');
    expect(makeMember()->user->hasVerifiedEmail())->toBeTrue()
        ->and($librarian->hasVerifiedEmail())->toBeTrue();

    asUser($librarian);
    $this->postJson('/api/members', memberPayload())->assertCreated();
    expect(User::where('email', 'rina@omahwacan.test')->first()->hasVerifiedEmail())->toBeTrue();

    Mail::assertNothingSent();
});

test('a verified member cannot ask for a code', function () {
    asUser(makeMember()->user);

    $this->postJson('/api/email/verification/send')->assertStatus(409)->assertJsonPath('code', 'EMAIL_ALREADY_VERIFIED');
});

test('staff cannot use the email verification endpoints', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/email/verification/send')->assertForbidden();
});

test('the email shows the code and no link', function () {
    $user = makeMember(['name' => 'Rina'])->user;
    $mail = new EmailVerificationCode($user, '482193', 10);

    $mail->assertSeeInHtml('482193')->assertSeeInHtml('Halo, Rina.')->assertDontSeeInHtml('href=');
    $mail->assertSeeInText('482193');
    expect($mail->envelope()->subject)->toBe('482193 adalah kode verifikasi Omah Wacan');
});
