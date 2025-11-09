<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /**
     * Form untuk membuat rating baru.
     */
    public function create()
    {
        // Ambil semua author untuk dropdown
        $authors = Author::orderBy('name')->get(['id', 'name']);

        // Kirim ke view
        return view('ratings.create', compact('authors'));
    }

    /**
     * Simpan rating baru ke database.
     */
    public function store(Request $request)
    {
        // Validasi input dari form
        $data = $request->validate([
            'author_id' => 'required|exists:authors,id',
            'book_id' => 'required|exists:books,id',
            'rating' => 'required|integer|between:1,10',
        ]);

        // Simpan ke tabel ratings
        Rating::create([
            'book_id' => $data['book_id'],
            'rating_score' => $data['rating'],
        ]);

        // Redirect ke halaman utama dengan pesan sukses
        return redirect()
            ->route('books.index')
            ->with('success', 'Rating berhasil disimpan.');
    }
}
