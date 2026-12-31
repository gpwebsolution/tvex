@extends('layouts.admin')
@section('title', 'Séries (admin)')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Séries</h1><a class="btn btn-primary" href="{{ route('admin.series.create') }}">Nova série</a></div>
<div class="row g-2 mb-3">
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input class="form-control" name="q" value="{{ $q }}" placeholder="Título"><button class="btn btn-primary">Buscar</button></form></div>
  <div class="col-md-6"><form method="post" action="{{ route('admin.series.import') }}" class="d-flex gap-2">@csrf<input class="form-control" type="number" name="tvmaze_id" min="1" placeholder="ID TVmaze para importar" required><button class="btn btn-outline-light text-nowrap">Importar TVmaze</button></form></div>
</div>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Título</th><th>Tipo</th><th>Temporadas</th><th>Nota</th><th></th></tr></thead>
<tbody>@forelse($series as $item)
<tr><td>{{ $item->title }}</td><td>{{ $item->kind }}</td><td>{{ $item->seasons_count }}</td><td>{{ $item->rating ?? '—' }}</td>
<td class="d-flex gap-2"><a class="btn btn-sm btn-outline-light" href="{{ route('admin.series.show', $item) }}">Temporadas</a><a class="btn btn-sm btn-outline-light" href="{{ route('admin.series.edit', $item) }}">Editar</a><form method="post" action="{{ route('admin.series.destroy', $item) }}" data-confirm="Excluir série?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td></tr>
@empty<tr><td colspan="5" class="text-secondary">Nenhuma série cadastrada.</td></tr>@endforelse</tbody></table></div>
{{ $series->links() }}
@endsection
