@extends('layouts.app')

@section('content')
<h1>🏆 Top 10 Most Famous Authors</h1>

<table border="1" width="60%" cellpadding="6" cellspacing="0">
  <thead style="background:#f2f2f2;">
    <tr>
      <th>No</th>
      <th>Author Name</th>
      <th>Voter</th>
    </tr>
  </thead>
  <tbody>
    @foreach($authors as $i => $a)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $a->name }}</td>
      <td>{{ $a->voter }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endsection
