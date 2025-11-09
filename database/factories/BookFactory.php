<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Author;
use App\Models\BookCategory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    public function definition()
    {
        return [
            'author_id' => Author::inRandomOrder()->value('id') ?? Author::factory(),
            'category_id' => BookCategory::inRandomOrder()->value('id') ?? BookCategory::factory(),
            'name' => $this->faker->unique()->sentence(3),
        ];
    }
}
