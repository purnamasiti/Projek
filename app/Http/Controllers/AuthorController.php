<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Support\Facades\DB;

class AuthorController extends Controller
{
    /**
     * Display the top 10 authors based on number of ratings > 5.
     */
    public function top()
    {
        // Query untuk mendapatkan top 10 penulis
        $authors = Author::select(
                'authors.id',
                'authors.name',
                DB::raw('COUNT(ratings.id) as voter')
            )
            ->join('books', 'books.author_id', '=', 'authors.id')
            ->join('ratings', 'ratings.book_id', '=', 'books.id')
            ->where('ratings.rating_score', '>', 5)
            ->groupBy('authors.id', 'authors.name')
            ->orderByDesc('voter')
            ->limit(10)
            ->get();

        // Kirim data ke view authors.top
        return view('authors.top', compact('authors'));
    }
}
