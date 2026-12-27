<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Reading\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Book> */
class ReadingBookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => rtrim(fake()->unique()->sentence(3), '.').' ('.fake()->name().')',
            'page' => 0,
            'total_pages' => fake()->numberBetween(120, 600),
        ];
    }
}
