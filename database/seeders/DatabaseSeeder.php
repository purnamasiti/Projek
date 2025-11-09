<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder; // <-- INI YANG HARUS DITAMBAHKAN
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


use Faker\Factory as Faker;

class DatabaseSeeder extends Seeder
{
    // public function run()
    // {
    //     $faker = Faker::create();

    //     // 1) Authors (1.000)
    //     $authors = [];
    //     for ($i = 0; $i < 1000; $i++) {
    //         $authors[] = [
    //             'name' => $faker->unique()->name,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ];
    //     }
    //     DB::table('authors')->insert($authors);

    //     // 2) Categories (3.000)
    //     $categories = [];
    //     for ($i = 0; $i < 3000; $i++) {
    //         $categories[] = [
    //             'name' => $faker->unique()->words(2, true) . ' ' . $i,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ];
    //     }
    //     DB::table('book_categories')->insert($categories);

    //     // fetch lists of ids for random picks
    //     $authorIds = DB::table('authors')->pluck('id')->toArray();
    //     $categoryIds = DB::table('book_categories')->pluck('id')->toArray();

    //     // 3) Books (100.000) -> batch insert chunks
    //     $booksBatch = [];
    //     $chunk = 2000; // sesuaikan memori, 2000 per batch
    //     for ($i = 1; $i <= 100000; $i++) {
    //         $booksBatch[] = [
    //             'author_id' => $faker->randomElement($authorIds),
    //             'category_id' => $faker->randomElement($categoryIds),
    //             'name' => $faker->unique()->sentence(3),
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ];
    //         if (count($booksBatch) >= $chunk) {
    //             DB::table('books')->insert($booksBatch);
    //             $booksBatch = [];
    //             // optional: echo progress
    //         }
    //     }
    //     if (!empty($booksBatch))
    //         DB::table('books')->insert($booksBatch);

    //     // refresh and pluck book ids in chunks to avoid memory spike
    //     // 4) Ratings (500.000) -> create random ratings assigned to books
    //     $totalRatings = 500000;
    //     $ratingsBatch = [];
    //     $batchSize = 5000;
    //     $bookIdsCursor = DB::table('books')->pluck('id')->toArray();

    //     for ($i = 0; $i < $totalRatings; $i++) {
    //         $ratingsBatch[] = [
    //             'book_id' => $faker->randomElement($bookIdsCursor),
    //             'rating_score' => $faker->numberBetween(1, 10),
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ];
    //         if (count($ratingsBatch) >= $batchSize) {
    //             DB::table('ratings')->insert($ratingsBatch);
    //             $ratingsBatch = [];
    //         }
    //     }
    //     if (!empty($ratingsBatch))
    //         DB::table('ratings')->insert($ratingsBatch);
    // }

    // database/seeders/DatabaseSeeder.php

    public function run()
    {
        $this->call([
                // Panggil seeder dummy
            DummyDataSeeder::class,
        ]);
    }
}

