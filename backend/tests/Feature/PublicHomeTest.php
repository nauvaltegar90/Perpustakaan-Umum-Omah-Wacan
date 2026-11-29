<?php

/*
 * Data publik untuk beranda: aturan pinjam di library-info dan urutan buku terbaru.
 */

test('library-info exposes the public loan rules without a token', function () {
    $this->getJson('/api/library-info')
        ->assertOk()
        ->assertJsonPath('data.opening_time', '07:00')
        ->assertJsonPath('data.loan_days', 7)
        ->assertJsonPath('data.pickup_days', 2)
        ->assertJsonPath('data.max_books', 3)
        ->assertJsonPath('data.late_fine_per_day', 1000)
        ->assertJsonMissingPath('data.damaged_fine')
        ->assertJsonMissingPath('data.lost_fine');
});

test('library-info follows the settings an admin saves', function () {
    asUser(makeUser('admin'));
    $this->putJson('/api/settings', settingsPayload(['loan_days' => 10, 'max_books' => 5]))->assertOk();

    $this->getJson('/api/library-info')
        ->assertJsonPath('data.loan_days', 10)
        ->assertJsonPath('data.max_books', 5);
});

test('books sort=newest lists the last added book first', function () {
    $first = makeBook(['title' => 'Cerita Lama']);
    $second = makeBook(['title' => 'Akar Rumput']);
    $third = makeBook(['title' => 'Bulan Baru']);

    $this->getJson('/api/books?sort=newest')
        ->assertOk()
        ->assertJsonPath('data.0.id', $third->id)
        ->assertJsonPath('data.1.id', $second->id)
        ->assertJsonPath('data.2.id', $first->id);
});

test('books keep the title order by default and for unknown sort values', function () {
    makeBook(['title' => 'Cerita Lama']);
    makeBook(['title' => 'Akar Rumput']);
    makeBook(['title' => 'Bulan Baru']);

    foreach (['/api/books', '/api/books?sort=apa-saja'] as $url) {
        $this->getJson($url)
            ->assertJsonPath('data.0.title', 'Akar Rumput')
            ->assertJsonPath('data.1.title', 'Bulan Baru')
            ->assertJsonPath('data.2.title', 'Cerita Lama');
    }
});
