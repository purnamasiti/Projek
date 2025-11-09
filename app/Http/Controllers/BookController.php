<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    /**
     * Display a listing of books with optional search and pagination.
     */
    public function index(Request $request)
    {
        // Ambil parameter per_page (default = 10)
        $perPage = (int) $request->get('per_page', 10);
        $perPage = in_array($perPage, range(10, 100, 10)) ? $perPage : 10;

        // Ambil parameter pencarian (search)
        $search = $request->get('search');

        // Query utama: join ke authors, categories, dan ratings
        $query = Book::select(
            'books.id',
            'books.name as book_name',
            'authors.name as author_name',
            'book_categories.name as category_name',
            DB::raw('COALESCE(AVG(ratings.rating_score), 0) as avg_rating'),
            DB::raw('COUNT(ratings.id) as voter')
        )
            ->leftJoin('authors', 'books.author_id', '=', 'authors.id')
            ->leftJoin('book_categories', 'books.category_id', '=', 'book_categories.id')
            ->leftJoin('ratings', 'ratings.book_id', '=', 'books.id')
            ->when($search, function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where(function ($qq) use ($like) {
                    $qq->where('books.name', 'like', $like)
                        ->orWhere('authors.name', 'like', $like);
                });
            })
            ->groupBy('books.id', 'books.name', 'authors.name', 'book_categories.name')
            ->orderByDesc('avg_rating');

        // Jika tidak ada pencarian atau pagination, tampilkan top 10 buku saja
        if (!$request->has('page') && !$request->has('search') && $perPage == 10) {
            $books = $query->limit(10)->get();
            return view('books.index', compact('books', 'perPage', 'search'));
        }

        // Jika ada pencarian atau pagination, gunakan paginate
        $books = $query->paginate($perPage)->withQueryString();
        return view('books.index', compact('books', 'perPage', 'search'));
    }

    /**
     * AJAX: Return books based on selected author.
     */
    public function booksByAuthor(Author $author)
    {
        $books = $author->books()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return response()->json($books);
    }
}
