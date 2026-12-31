@extends('layouts.admin')
@section('title', $movie->exists ? 'Editar filme' : 'Novo filme')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">{{ $movie->exists ? 'Editar filme' : 'Novo filme' }}</h1>
<form method="post" action="{{ $movie->exists ? route('admin.movies.update', $movie) : route('admin.movies.store') }}" class="card p-4">
@csrf @if($movie->exists) @method('PUT') @endif
<div class="row g-3">
  <div class="col-md-8"><label class="form-label">Título</label><input class="form-control" name="title" value="{{ old('title', $movie->title) }}" required></div>
  <div class="col-md-4"><label class="form-label">Slug (opcional)</label><input class="form-control" name="slug" value="{{ old('slug', $movie->slug) }}"></div>
  <div class="col-md-6"><label class="form-label">Título original</label><input class="form-control" name="original_title" value="{{ old('original_title', $movie->original_title) }}"></div>
  <div class="col-md-3"><label class="form-label">Tipo</label><select class="form-select" name="kind">@foreach(['standard'=>'Padrão','cartoon'=>'Desenho','documentary'=>'Documentário'] as $v=>$l)<option value="{{ $v }}" @selected(old('kind', $movie->kind ?? 'standard')===$v)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label">Categoria</label><select class="form-select" name="category_id"><option value="">Nenhuma</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $movie->category_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div class="col-12"><label class="form-label">Sinopse</label><textarea class="form-control" name="overview" rows="3">{{ old('overview', $movie->overview) }}</textarea></div>
  <div class="col-md-3"><label class="form-label">Lançamento</label><input class="form-control" type="date" name="released_on" value="{{ old('released_on', $movie->released_on?->format('Y-m-d')) }}"></div>
  <div class="col-md-3"><label class="form-label">Duração (min)</label><input class="form-control" type="number" name="runtime" value="{{ old('runtime', $movie->runtime) }}" min="0"></div>
  <div class="col-md-3"><label class="form-label">Nota</label><input class="form-control" type="number" step="0.1" min="0" max="10" name="rating" value="{{ old('rating', $movie->rating) }}"></div>
  <div class="col-md-3"><label class="form-label">Classificação</label><input class="form-control" name="age_rating" value="{{ old('age_rating', $movie->age_rating) }}"></div>
  <div class="col-md-4"><label class="form-label">Pôster (URL)</label><input class="form-control" name="poster_url" value="{{ old('poster_url', $movie->poster_url) }}"></div>
  <div class="col-md-4"><label class="form-label">Backdrop (URL)</label><input class="form-control" name="backdrop_url" value="{{ old('backdrop_url', $movie->backdrop_url) }}"></div>
  <div class="col-md-4"><label class="form-label">Trailer (URL)</label><input class="form-control" name="trailer_url" value="{{ old('trailer_url', $movie->trailer_url) }}"></div>
  <div class="col-md-4"><label class="form-label">Direção</label><input class="form-control" name="director" value="{{ old('director', $directorText) }}"></div>
  <div class="col-md-8"><label class="form-label">Elenco (separado por vírgula)</label><input class="form-control" name="cast" value="{{ old('cast', $castText) }}"></div>
  <div class="col-12"><label class="form-label">Gêneros (separados por vírgula)</label><input class="form-control" name="genres" value="{{ old('genres', $genresText) }}"></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Salvar</button><a class="btn btn-outline-light" href="{{ route('admin.movies.index') }}">Voltar</a></div>
</form>
@endsection
