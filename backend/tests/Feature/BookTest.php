<?php

use App\Models\Book;
use App\Models\Category;

test('a librarian creates a book and available copies start equal to total copies', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', bookPayload(['total_copies' => 5]))
        ->assertCreated()
        ->assertJsonPath('data.total_copies', 5)
        ->assertJsonPath('data.available_copies', 5);
});

test('creating a book validates the required fields', function () {
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', ['title' => '', 'author' => '', 'print_status' => 'x', 'total_copies' => -1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_id', 'title', 'author', 'print_status', 'total_copies']);
});

test('BR-56 a duplicate ISBN is rejected', function () {
    makeBook(['isbn' => 'ISBN-001']);
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', bookPayload(['title' => 'Lain', 'isbn' => 'ISBN-001']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['isbn']);
});

test('S-19a a similar book is rejected with the existing book data', function () {
    makeBook([
        'title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata',
        'publisher' => 'Penerbit Cahaya', 'published_year' => 2008, 'total_copies' => 3,
    ]);
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', bookPayload([
        'title' => '  laskar   PELANGI ', 'author' => 'andrea hirata',
        'publisher' => 'penerbit cahaya', 'published_year' => 2008,
    ]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'SIMILAR_BOOK')
        ->assertJsonPath('similar.total_copies', 3);

    expect(Book::count())->toBe(1);
});

test('S-19b confirm true creates the similar book anyway', function () {
    makeBook(['title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata']);
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', bookPayload([
        'title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata', 'confirm' => true,
    ]))->assertCreated();

    expect(Book::count())->toBe(2);
});

test('S-19c a different publisher is not a similar book', function () {
    makeBook(['title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata', 'publisher' => 'Penerbit A']);
    asUser(makeUser('librarian'));

    $this->postJson('/api/books', bookPayload([
        'title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata', 'publisher' => 'Penerbit B',
    ]))->assertCreated();
});

test('BR-42 changing total copies shifts available copies by the difference', function () {
    $book = makeBook(['total_copies' => 4, 'available_copies' => 2]); // 2 sedang keluar
    asUser(makeUser('librarian'));

    $this->putJson("/api/books/{$book->id}", bookPayload([
        'category_id' => $book->category_id, 'title' => $book->title, 'author' => $book->author, 'total_copies' => 6,
    ]))
        ->assertOk()
        ->assertJsonPath('data.total_copies', 6)
        ->assertJsonPath('data.available_copies', 4);
});

test('BR-42 total copies below the copies on loan is rejected with INVALID_STOCK', function () {
    $book = makeBook(['total_copies' => 4, 'available_copies' => 2]);
    asUser(makeUser('librarian'));

    $this->putJson("/api/books/{$book->id}", bookPayload([
        'category_id' => $book->category_id, 'title' => $book->title, 'author' => $book->author, 'total_copies' => 1,
    ]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_STOCK');

    expect($book->refresh()->total_copies)->toBe(4);
});

test('BR-50 a book with loan history cannot be deleted but an unused book can', function () {
    $used = makeBook();
    makeLoan(makeMember(), [$used], 'returned');
    $free = makeBook();
    asUser(makeUser('admin'));

    $this->deleteJson("/api/books/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'IN_USE');

    $this->deleteJson("/api/books/{$free->id}")->assertOk();
    expect(Book::find($free->id))->toBeNull();
});

test('BR-50 a category that still has books cannot be deleted', function () {
    $book = makeBook();
    $empty = Category::create(['name' => 'Kosong']);
    asUser(makeUser('admin'));

    $this->deleteJson("/api/categories/{$book->category_id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'IN_USE');

    $this->deleteJson("/api/categories/{$empty->id}")->assertOk();
});

test('only an admin manages categories and names must be unique', function () {
    makeBook(); // membuat kategori "Buku Umum"

    asUser(makeUser('admin'));
    $this->postJson('/api/categories', ['name' => 'Buku Anak'])->assertCreated();
    $this->postJson('/api/categories', ['name' => 'Buku Anak'])->assertUnprocessable();
});

test('the public catalog filters by search, availability, and paginates', function () {
    makeBook(['title' => 'Laskar Pelangi', 'total_copies' => 2]);
    makeBook(['title' => 'Bumi Manusia', 'total_copies' => 0]);

    $this->getJson('/api/books?search=laskar')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/books?available=1')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/books?per_page=1')->assertOk()->assertJsonPath('meta.per_page', 1);
});
