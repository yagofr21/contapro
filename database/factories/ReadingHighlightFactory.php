<?php

namespace Database\Factories;

use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Highlight;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Highlight> */
class ReadingHighlightFactory extends Factory
{
    protected $model = Highlight::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'user_id' => fn (array $attributes) => Book::query()->findOrFail($attributes['book_id'])->user_id,
            'fingerprint' => hash('sha256', fake()->unique()->uuid()),
            'kind' => HighlightKind::Highlight,
            'metadata' => '- Seu destaque na página 10',
            'body' => fake()->sentence(12),
            'marked_on' => null,
        ];
    }
}
