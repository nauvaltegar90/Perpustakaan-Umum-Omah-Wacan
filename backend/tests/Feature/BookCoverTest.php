<?php

use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Gambar uji dibuat dari bytes PNG asli (1x1 piksel), karena container tidak
 * memasang ekstensi GD yang dibutuhkan UploadedFile::fake()->image().
 */
function fakeCover(string $name = 'sampul.png'): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png);
}

beforeEach(fn () => Storage::fake(BookService::COVER_DISK));

test('a book without a cover has a null cover_url and the cover route returns 404', function () {
    $book = makeBook();

    $this->getJson("/api/books/{$book->id}")->assertOk()->assertJsonPath('data.cover_url', null);
    $this->get("/api/books/{$book->id}/cover")->assertNotFound();
});

test('an admin uploads a cover and anyone can view it through cover_url', function () {
    $book = makeBook();
    asUser(makeUser('admin'));

    $url = $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json'])
        ->assertOk()
        ->json('data.cover_url');

    $path = $book->refresh()->cover_path;
    expect($path)->toStartWith(BookService::COVER_DIR.'/');
    Storage::disk(BookService::COVER_DISK)->assertExists($path);
    expect($url)->toContain("/api/books/{$book->id}/cover?v=");

    $this->get("/api/books/{$book->id}/cover")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

test('replacing a cover deletes the old file and changes the cache-busting url', function () {
    $book = makeBook();
    asUser(makeUser('admin'));

    $first = $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover('a.png')], ['Accept' => 'application/json'])
        ->json('data.cover_url');
    $oldPath = $book->refresh()->cover_path;

    $second = $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover('b.png')], ['Accept' => 'application/json'])
        ->assertOk()
        ->json('data.cover_url');

    expect($second)->not->toBe($first);
    Storage::disk(BookService::COVER_DISK)->assertMissing($oldPath);
    Storage::disk(BookService::COVER_DISK)->assertExists($book->refresh()->cover_path);
});

test('an admin removes a cover and the file is deleted', function () {
    $book = makeBook();
    asUser(makeUser('admin'));
    $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json']);
    $path = $book->refresh()->cover_path;

    $this->deleteJson("/api/books/{$book->id}/cover")
        ->assertOk()
        ->assertJsonPath('data.cover_url', null);

    expect($book->refresh()->cover_path)->toBeNull();
    Storage::disk(BookService::COVER_DISK)->assertMissing($path);
});

test('the cover must be a jpg, png, or webp image of at most 2 MB', function () {
    $book = makeBook();
    asUser(makeUser('admin'));

    $this->postJson("/api/books/{$book->id}/cover", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cover']);

    $this->post("/api/books/{$book->id}/cover", [
        'cover' => UploadedFile::fake()->createWithContent('bukan-gambar.pdf', '%PDF-1.4 uji'),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Sampul harus berupa gambar JPG, PNG, atau WebP.');

    $this->post("/api/books/{$book->id}/cover", [
        'cover' => fakeCover()->size(3000),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ukuran gambar sampul maksimal 2 MB.');

    expect($book->refresh()->cover_path)->toBeNull();
});

test('only an admin can upload or remove a cover', function () {
    $book = makeBook();

    $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json'])
        ->assertUnauthorized();

    foreach (['librarian', 'member'] as $role) {
        asUser($role === 'member' ? makeMember()->user : makeUser($role));

        $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->deleteJson("/api/books/{$book->id}/cover")->assertForbidden();
    }

    expect($book->refresh()->cover_path)->toBeNull();
});

test('loan items carry the book cover_url and category_id', function () {
    $withCover = makeBook();
    $plain = makeBook();
    asUser(makeUser('admin'));
    $url = $this->post("/api/books/{$withCover->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json'])
        ->json('data.cover_url');

    $member = makeMember();
    asUser($member->user);
    $this->postJson('/api/loans', ['book_ids' => [$withCover->id, $plain->id]])->assertCreated();

    $items = collect($this->getJson('/api/my/loans')->assertOk()->json('data.0.items'))
        ->keyBy('book.id');

    expect($items[$withCover->id]['book']['cover_url'])->toBe($url)
        ->and($items[$withCover->id]['book']['category_id'])->toBe($withCover->category_id)
        ->and($items[$plain->id]['book']['cover_url'])->toBeNull();
});

test('deleting a book also deletes its cover file', function () {
    $book = makeBook();
    asUser(makeUser('admin'));
    $this->post("/api/books/{$book->id}/cover", ['cover' => fakeCover()], ['Accept' => 'application/json']);
    $path = $book->refresh()->cover_path;

    $this->deleteJson("/api/books/{$book->id}")->assertOk();

    expect(Book::find($book->id))->toBeNull();
    Storage::disk(BookService::COVER_DISK)->assertMissing($path);
});
