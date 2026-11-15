<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => fn () => Category::firstOrCreate(['name' => 'Buku Umum'])->id,
            'title' => rtrim(fake()->sentence(3), '.'),
            'author' => fake()->name(),
            'print_status' => Book::PRINT_IN,
            'total_copies' => 3,
            'available_copies' => fn (array $attributes) => $attributes['total_copies'],
        ];
    }

    public function outOfPrint(): static
    {
        return $this->state(fn () => ['print_status' => Book::PRINT_OUT]);
    }
}
