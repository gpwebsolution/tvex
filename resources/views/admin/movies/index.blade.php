@extends('layouts.admin')
@section('title', 'Filmes (admin)')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Filmes</h1><a class="btn btn-primary" href="{{ route('admin.movies.create') }}">Novo filme</a></div>
<div class="row g-2 mb-3">
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input class="form-control" name="q" value="{{ $q }}" placeholder="Título"><button class="btn btn-primary">Buscar</button></form></div>
  <div class="col-md-6"><form method="post" action="{{ route('admin.movies.import') }}" class="d-flex gap-2">@csrf<input class="form-control" type="number" name="tmdb_id" min="1" placeholder="ID TMDB para importar" required><button class="btn btn-outline-light text-nowrap">Importar TMDB</button></form></div>
</div>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Título</th><th>Tipo</th><th>Categoria</th><th>Nota</th><th></th></tr></thead>
<tbody>@forelse($movies as $movie)
<tr><td>{{ $movie->title }}</td><td>{{ $movie->kind }}</td><td>{{ $movie->category?->name ?? '—' }}</td><td>{{ $movie->rating ?? '—' }}</td>
<td class="d-flex gap-2"><a class="btn btn-sm btn-outline-light" href="{{ route('admin.movies.edit', $movie) }}">Editar</a><form method="post" action="{{ route('admin.movies.destroy', $movie) }}" data-confirm="Excluir filme?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td></tr>
@empty<tr><td colspan="5" class="text-secondary">Nenhum filme cadastrado.</td></tr>@endforelse</tbody></table></div>
{{ $movies->links() }}
@endsection
