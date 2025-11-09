@extends('layouts.app')

@section('content')
<h1>📚 List of Books</h1>

<form method="GET" action="{{ route('books.index') }}" style="margin-bottom:20px;">
  <label>Show:
    <select name="per_page">
      @foreach(range(10,100,10) as $n)
        <option value="{{ $n }}" {{ isset($perPage) && $perPage==$n ? 'selected' : '' }}>{{ $n }}</option>
      @endforeach
    </select> entries
  </label>

  <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari buku atau penulis" style="margin-left:10px;">
  <button type="submit">Filter</button>
</form>

<table border="1" width="100%" cellpadding="6" cellspacing="0">
  <thead style="background:#f2f2f2;">
    <tr>
      <th>No</th>
      <th>Book Name</th>
      <th>Category</th>
      <th>Author</th>
      <th>Average Rating</th>
      <th>Voter</th>
    </tr>
  </thead>
  <tbody>
    @foreach($books as $i => $b)
    <tr>
      <td>
        {{ ($books instanceof \Illuminate\Pagination\LengthAwarePaginator) 
          ? (($books->currentPage()-1)*$books->perPage()) + $i + 1 
          : $i + 1 }}
      </td>
      <td>{{ $b->book_name }}</td>
      <td>{{ $b->category_name }}</td>
      <td>{{ $b->author_name }}</td>
      <td>{{ number_format($b->avg_rating, 2) }}</td>
      <td>{{ $b->voter }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

@if($books instanceof \Illuminate\Pagination\LengthAwarePaginator)
  <div style="margin-top:10px;">
    {{ $books->links() }}
  </div>
@endif
@endsection
