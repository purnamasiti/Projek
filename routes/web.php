<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\RatingController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Ini adalah daftar route untuk aplikasi TimedoorBookRatingSystem.
| Route ini menghubungkan URL dengan controller yang sesuai.
|
*/

// Halaman utama: daftar buku

Route::get('/perpustakaan', function () {
    return view('welcome'); // Akan mencari file resources/views/welcome.blade.php
});
// Route::get('/', [BookController::class, 'index'])->name('books.index');

// Route yang memicu error 500 sebelumnya (Book Controller Index)
Route::get('/books', [BookController::class, 'index'])->name('books.index');

// Halaman Top 10 penulis paling terkenal
Route::get('/authors/top', [AuthorController::class, 'top'])->name('authors.top');

// Halaman form input rating
Route::get('/rating/create', [RatingController::class, 'create'])->name('ratings.create');

// Proses penyimpanan rating baru
Route::post('/rating', [RatingController::class, 'store'])->name('ratings.store');

// Route AJAX untuk mengambil buku berdasarkan author
Route::get('/api/books-by-author/{author}', [BookController::class, 'booksByAuthor']);
