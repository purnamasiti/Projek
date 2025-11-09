<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Laravel Books</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    nav a { margin-right: 15px; text-decoration: none; color: blue; }
    nav a:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <nav>
    <a href="{{ route('books.index') }}">📚 Books</a>
    <a href="{{ route('authors.top') }}">🏆 Top Authors</a>
    <a href="{{ route('ratings.create') }}">⭐ Add Rating</a>
  </nav>
  <hr>
  @yield('content')
</body>
</html>
