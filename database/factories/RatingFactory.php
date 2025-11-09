<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Book;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Rating>
 */
class RatingFactory extends Factory
{
    public function definition()
    {
        return [
            'book_id' => Book::inRandomOrder()->value('id') ?? Book::factory(),
            'rating_score' => $this->faker->numberBetween(1, 10),
        ];
    }
}
