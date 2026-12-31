@extends('layouts.admin')
@section('title', 'Séries (admin)')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Séries</h1><a class="btn btn-primary" href="{{ route('admin.series.create') }}">Nova série</a></div>
<div class="row g-2 mb-3">
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input type="hidden" name="import_q" value="{{ $importQuery ?? '' }}"><input class="form-control" name="q" value="{{ $q }}" placeholder="Título"><button class="btn btn-primary">Buscar</button></form></div>
  <div class="col-md-6"><form method="get" class="d-flex gap-2" role="search"><input type="hidden" name="q" value="{{ $q }}"><input class="form-control" name="import_q" value="{{ $importQuery ?? '' }}" placeholder="Buscar série no TVmaze por nome"><button class="btn btn-outline-light text-nowrap">Buscar no TVmaze</button></form></div>
</div>
@if(($importQuery ?? '') !== '')
<div class="card p-3 mb-3">
  <h2 class="h6 mb-2">Resultados TVmaze para "{{ $importQuery }}"</h2>
  @if(empty($importResults))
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
        <form method="post" action="{{ route('admin.series.import') }}">@csrf<input type="hidden" name="tvmaze_id" value="{{ $result['tvmaze_id'] }}"><button class="btn btn-sm btn-primary text-nowrap">Importar</button></form>
      </div>
      @endforeach
    </div>
  @endif
</div>
@endif
@if(($importRuns ?? collect())->isNotEmpty())
<div class="card p-3 mb-3">
  <h2 class="h6 mb-2">Últimas importações TVmaze</h2>
  <ul class="list-unstyled mb-0">
    @foreach($importRuns as $run)
      <li class="small mb-1"><span class="badge {{ $run->status === 'success' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $run->status === 'success' ? 'Sucesso' : 'Falha' }}</span> TVmaze #{{ $run->external_id }} · {{ $run->created_at?->format('d/m/Y H:i') }} @if($run->message)<span class="text-secondary">— {{ $run->message }}</span>@endif</li>
    @endforeach
  </ul>
</div>
@endif
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Título</th><th>Tipo</th><th>Temporadas</th><th>Nota</th><th></th></tr></thead>
<tbody>@forelse($series as $item)
<tr><td>{{ $item->title }}</td><td>{{ $item->kind }}</td><td>{{ $item->seasons_count }}</td><td>{{ $item->rating ?? '—' }}</td>
<td class="d-flex gap-2"><a class="btn btn-sm btn-outline-light" href="{{ route('admin.series.show', $item) }}">Temporadas</a><a class="btn btn-sm btn-outline-light" href="{{ route('admin.series.edit', $item) }}">Editar</a><form method="post" action="{{ route('admin.series.destroy', $item) }}" data-confirm="Excluir série?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td></tr>
@empty<tr><td colspan="5" class="text-secondary">Nenhuma série cadastrada.</td></tr>@endforelse</tbody></table></div>
{{ $series->links() }}
@endsection
