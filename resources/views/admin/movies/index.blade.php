@extends('layouts.admin')
@section('title', 'Filmes (admin)')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Filmes</h1><a class="btn btn-primary" href="{{ route('admin.movies.create') }}">Novo filme</a></div>
<div class="row g-2 mb-3">
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input type="hidden" name="import_q" value="{{ $importQuery ?? '' }}"><input class="form-control" name="q" value="{{ $q }}" placeholder="Título"><button class="btn btn-primary">Buscar</button></form></div>
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input type="hidden" name="q" value="{{ $q }}"><input class="form-control" name="import_q" value="{{ $importQuery ?? '' }}" placeholder="Buscar filme no TMDB por nome"><button class="btn btn-outline-light text-nowrap">Buscar no TMDB</button></form></div>
</div>
@if(($importQuery ?? '') !== '')
<div class="card p-3 mb-3">
  <h2 class="h6 mb-2">Resultados TMDB para "{{ $importQuery }}"</h2>
  @if(!($importConfigured ?? false))
    <p class="text-secondary mb-0">Configure <code>TMDB_TOKEN</code> para buscar no TMDB.</p>
  @elseif(empty($importResults))
    <p class="text-secondary mb-0">Nenhum resultado encontrado.</p>
  @else
    <div class="list-group">
      @foreach($importResults as $result)
      <div class="list-group-item d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
          <strong>{{ $result['title'] }}</strong>
          <div class="tv-meta">{{ $result['released_on'] ?: 'Sem data' }} @if($result['rating']) · Nota {{ $result['rating'] }} @endif</div>
          @if($result['overview'])<p class="small mb-0 mt-1">{{ \Illuminate\Support\Str::limit($result['overview'], 180) }}</p>@endif
        </div>
        <form method="post" action="{{ route('admin.movies.import') }}">@csrf<input type="hidden" name="tmdb_id" value="{{ $result['tmdb_id'] }}"><button class="btn btn-sm btn-primary text-nowrap">Importar</button></form>
      </div>
      @endforeach
    </div>
  @endif
</div>
@endif
@if(($importRuns ?? collect())->isNotEmpty())
<div class="card p-3 mb-3">
  <h2 class="h6 mb-2">Últimas importações TMDB</h2>
  <ul class="list-unstyled mb-0">
    @foreach($importRuns as $run)
      <li class="small mb-1"><span class="badge {{ $run->status === 'success' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $run->status === 'success' ? 'Sucesso' : 'Falha' }}</span> TMDB #{{ $run->external_id }} · {{ $run->created_at?->format('d/m/Y H:i') }} @if($run->message)<span class="text-secondary">— {{ $run->message }}</span>@endif</li>
    @endforeach
  </ul>
</div>
@endif
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Título</th><th>Tipo</th><th>Categoria</th><th>Nota</th><th></th></tr></thead>
<tbody>@forelse($movies as $movie)
<tr><td>{{ $movie->title }}</td><td>{{ $movie->kind }}</td><td>{{ $movie->category?->name ?? '—' }}</td><td>{{ $movie->rating ?? '—' }}</td>
<td class="d-flex gap-2"><a class="btn btn-sm btn-outline-light" href="{{ route('admin.movies.edit', $movie) }}">Editar</a><form method="post" action="{{ route('admin.movies.destroy', $movie) }}" data-confirm="Excluir filme?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td></tr>
@empty<tr><td colspan="5" class="text-secondary">Nenhum filme cadastrado.</td></tr>@endforelse</tbody></table></div>
{{ $movies->links() }}
@endsection
