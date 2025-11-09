<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = ['author_id', 'category_id', 'name'];

    /**
     * Relasi ke Author (buku ini milik siapa)
     */
    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * Relasi ke Kategori
     */
    public function category()
    {
        return $this->belongsTo(BookCategory::class, 'category_id');
    }

    /**
     * Relasi ke Rating (satu buku bisa punya banyak rating)
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }
}
