<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\Rating;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyDataSeeder extends Seeder
{
    public function run()
    {
        // Pastikan tabel kosong sebelum diisi (opsional)
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Author::truncate();
        BookCategory::truncate();
        Book::truncate();
        Rating::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // --- 1. DATA AUTHOR (3 data) ---
        $author1 = Author::create(['name' => 'Tere Liye']);
        $author2 = Author::create(['name' => 'Andrea Hirata']);
        $author3 = Author::create(['name' => 'Fiersa Besari']);
        // Tambahkan 2 Author lagi
        $author4 = Author::create(['name' => 'Dee Lestari']);
        $author5 = Author::create(['name' => 'Pramoedya Ananta Toer']);

        // --- 2. DATA CATEGORY (3 data) ---
        $cat1 = BookCategory::create(['name' => 'Fiksi Remaja']);
        $cat2 = BookCategory::create(['name' => 'Non-Fiksi/Biografi']);
        $cat3 = BookCategory::create(['name' => 'Petualangan']);
        // Tambahkan 2 Category lagi
        $cat4 = BookCategory::create(['name' => 'Fantasi']);
        $cat5 = BookCategory::create(['name' => 'Sejarah']);


        // ==========================================================
        // --- 3. DATA BOOKS (DIPERPANJANG MENJADI 20 DATA) ---
        // ==========================================================
        $booksData = [
            // 5 Buku dari Author 1 (Tere Liye)
            ['author_id' => $author1->id, 'category_id' => $cat1->id, 'name' => 'Bumi', 'publication_year' => 2014],
            ['author_id' => $author1->id, 'category_id' => $cat4->id, 'name' => 'Bulan', 'publication_year' => 2015],
            ['author_id' => $author1->id, 'category_id' => $cat1->id, 'name' => 'Matahari', 'publication_year' => 2016],
            ['author_id' => $author1->id, 'category_id' => $cat4->id, 'name' => 'Bintang', 'publication_year' => 2017],
            ['author_id' => $author1->id, 'category_id' => $cat1->id, 'name' => 'Komet', 'publication_year' => 2018],

            // 5 Buku dari Author 2 (Andrea Hirata)
            ['author_id' => $author2->id, 'category_id' => $cat3->id, 'name' => 'Laskar Pelangi', 'publication_year' => 2005],
            ['author_id' => $author2->id, 'category_id' => $cat3->id, 'name' => 'Sang Pemimpi', 'publication_year' => 2006],
            ['author_id' => $author2->id, 'category_id' => $cat2->id, 'name' => 'Edensor', 'publication_year' => 2007],
            ['author_id' => $author2->id, 'category_id' => $cat3->id, 'name' => 'Maryamah Karpov', 'publication_year' => 2008],
            ['author_id' => $author2->id, 'category_id' => $cat2->id, 'name' => 'Ayah', 'publication_year' => 2015],

            // 4 Buku dari Author 3 (Fiersa Besari)
            ['author_id' => $author3->id, 'category_id' => $cat2->id, 'name' => 'Garis Waktu', 'publication_year' => 2016],
            ['author_id' => $author3->id, 'category_id' => $cat2->id, 'name' => 'Konspirasi Alam Semesta', 'publication_year' => 2017],
            ['author_id' => $author3->id, 'category_id' => $cat3->id, 'name' => 'Arah Langkah', 'publication_year' => 2018],
            ['author_id' => $author3->id, 'category_id' => $cat2->id, 'name' => 'Catatan Juang', 'publication_year' => 2019],

            // 3 Buku dari Author 4 (Dee Lestari)
            ['author_id' => $author4->id, 'category_id' => $cat4->id, 'name' => 'Supernova: Ksatria, Puteri, & Bintang Jatuh', 'publication_year' => 2001],
            ['author_id' => $author4->id, 'category_id' => $cat4->id, 'name' => 'Perahu Kertas', 'publication_year' => 2009],
            ['author_id' => $author4->id, 'category_id' => $cat3->id, 'name' => 'Aroma Karsa', 'publication_year' => 2018],

            // 3 Buku dari Author 5 (Pramoedya Ananta Toer)
            ['author_id' => $author5->id, 'category_id' => $cat5->id, 'name' => 'Bumi Manusia', 'publication_year' => 1980],
            ['author_id' => $author5->id, 'category_id' => $cat5->id, 'name' => 'Anak Semua Bangsa', 'publication_year' => 1980],
        ];

        // Simpan semua buku dalam array untuk kemudahan mengambil ID
        $books = [];
        foreach ($booksData as $data) {
            $books[] = Book::create($data);
        }


        // ==========================================================
        // --- 4. DATA RATINGS (20 Data Rating yang Berbeda) ---
        // ==========================================================
        // Kita gunakan perulangan dan ambil ID buku secara berurutan
        $allBookIds = collect($books)->pluck('id')->toArray();
        $faker = \Faker\Factory::create();

        for ($i = 0; $i < 20; $i++) {
            Rating::create([
                // Mengambil ID buku secara acak dari 20 buku yang ada
                'book_id' => $faker->randomElement($allBookIds),
                // Rating 1 sampai 5
                'rating_score' => $faker->numberBetween(1, 5),
            ]);
        }

        // Bonus: Tambahkan 10 rating lagi untuk Buku pertama (ID 1) agar ratingnya menonjol
        for ($i = 0; $i < 10; $i++) {
            Rating::create([
                'book_id' => $books[0]->id, // ID Buku 'Bumi'
                'rating_score' => 5,
            ]);
        }
    }
}