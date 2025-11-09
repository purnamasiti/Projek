@extends('layouts.app')

@section('content')
<h1>⭐ Input Rating</h1>

<form method="POST" action="{{ route('ratings.store') }}">
  @csrf

  <div style="margin-bottom:10px;">
    <label>Author:</label><br>
    <select id="author_select" name="author_id" required>
      <option value="">-- Pilih Author --</option>
      @foreach($authors as $author)
        <option value="{{ $author->id }}">{{ $author->name }}</option>
      @endforeach
    </select>
  </div>

  <div style="margin-bottom:10px;">
    <label>Book:</label><br>
    <select id="book_select" name="book_id" required>
      <option value="">Pilih author dulu</option>
    </select>
  </div>

  <div style="margin-bottom:10px;">
    <label>Rating:</label><br>
    <select name="rating" required>
      @foreach(range(1,10) as $n)
        <option value="{{ $n }}">{{ $n }}</option>
      @endforeach
    </select>
  </div>

  <div style="margin-bottom:10px;">
    <label>Voter Name (opsional):</label><br>
    <input type="text" name="voter_name" maxlength="100" placeholder="Nama kamu (opsional)">
  </div>

  <button type="submit">Simpan</button>
</form>

<script>
document.getElementById('author_select').addEventListener('change', function(){
  const authorId = this.value;
  const bookSelect = document.getElementById('book_select');
  bookSelect.innerHTML = '<option>Loading...</option>';

  if (!authorId) {
    bookSelect.innerHTML = '<option value="">Pilih author dulu</option>';
    return;
  }

  fetch(`/api/books-by-author/${authorId}`)
    .then(r => r.json())
    .then(data => {
      bookSelect.innerHTML = '<option value="">Pilih buku</option>';
      data.forEach(b => {
        const opt = document.createElement('option');
        opt.value = b.id;
        opt.text = b.name;
        bookSelect.appendChild(opt);
      });
    })
    .catch(() => {
      bookSelect.innerHTML = '<option value="">Error loading books</option>';
    });
});
</script>
@endsection
