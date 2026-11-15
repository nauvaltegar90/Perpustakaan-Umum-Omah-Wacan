<?php

dataset('endpoints', [
    'GET /settings' => ['GET', '/api/settings', ['admin', 'librarian']],
    'PUT /settings' => ['PUT', '/api/settings', ['admin']],
    'GET /librarians' => ['GET', '/api/librarians', ['admin']],
    'POST /categories' => ['POST', '/api/categories', ['admin']],
    'POST /books' => ['POST', '/api/books', ['admin', 'librarian']],
    'DELETE /books/{book}' => ['DELETE', '/api/books/{book}', ['admin']],
    'GET /members' => ['GET', '/api/members', ['admin', 'librarian']],
    'POST /members' => ['POST', '/api/members', ['admin', 'librarian']],
    'GET /loans' => ['GET', '/api/loans', ['admin', 'librarian']],
    'PUT /loans/{loan}/handover' => ['PUT', '/api/loans/{loan}/handover', ['admin', 'librarian']],
    'GET /fines' => ['GET', '/api/fines', ['admin', 'librarian']],
    'GET /dashboard/stats' => ['GET', '/api/dashboard/stats', ['admin', 'librarian']],
    'PUT /loan-items/{item}/condition' => ['PUT', '/api/loan-items/{item}/condition', ['admin']],
    'PUT /loan-items/{item}/replace' => ['PUT', '/api/loan-items/{item}/replace', ['admin', 'librarian']],
    'POST /loans' => ['POST', '/api/loans', ['member']],
    'GET /my/quota' => ['GET', '/api/my/quota', ['member']],
]);

test('S-16 each endpoint answers 403 to roles that are not allowed', function (string $method, string $uri, array $allowed) {
    $book = makeBook();
    $member = makeMember();
    $loan = makeLoan($member, [$book]);

    $uri = str_replace(
        ['{book}', '{loan}', '{item}'],
        [$book->id, $loan->id, $loan->items->first()->id],
        $uri,
    );

    // Urutan ini disengaja: peran yang boleh dan bisa mengubah data diuji paling akhir.
    foreach (['member', 'librarian', 'admin'] as $role) {
        asUser($role === 'member' ? $member->user : makeUser($role));

        $status = $this->json($method, $uri, [])->status();

        if (in_array($role, $allowed, true)) {
            expect($status)->not->toBe(403);
            expect($status)->not->toBe(401);
        } else {
            expect($status)->toBe(403);
        }
    }
})->with('endpoints');

test('S-16e endpoints that need a login answer 401 without a token', function (string $method, string $uri) {
    $this->json($method, $uri, [])->assertUnauthorized();
})->with([
    'GET /loans' => ['GET', '/api/loans'],
    'POST /loans' => ['POST', '/api/loans'],
    'GET /my/quota' => ['GET', '/api/my/quota'],
    'GET /members' => ['GET', '/api/members'],
    'GET /settings' => ['GET', '/api/settings'],
]);

test('S-16d a member opening or cancelling a loan of someone else gets 404', function () {
    $owner = makeMember();
    $other = makeMember();
    $loan = makeLoan($owner, [makeBook()]);

    asUser($other->user);
    $this->getJson("/api/loans/{$loan->id}")->assertNotFound();
    $this->putJson("/api/loans/{$loan->id}/cancel")->assertNotFound();

    asUser($owner->user);
    $this->getJson("/api/loans/{$loan->id}")->assertOk();

    asUser(makeUser('librarian'));
    $this->getJson("/api/loans/{$loan->id}")->assertOk();
});

test('public catalog endpoints need no token', function () {
    $this->getJson('/api/books')->assertOk();
    $this->getJson('/api/categories')->assertOk();
    $this->getJson('/api/library-info')->assertOk()->assertJsonPath('data.closing_time', '22:00');
});
