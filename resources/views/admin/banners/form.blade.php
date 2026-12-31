@extends('layouts.admin')
@section('title', $banner->exists ? 'Editar banner' : 'Novo banner')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">{{ $banner->exists ? 'Editar banner' : 'Novo banner' }}</h1>
<form method="post" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="card p-4">
@csrf @if($banner->exists) @method('PUT') @endif
<div class="row g-3">
  <div class="col-md-8"><label class="form-label">Título</label><input class="form-control" name="title" value="{{ old('title', $banner->title) }}" required></div>
  <div class="col-md-4"><label class="form-label">Posição</label><input class="form-control" type="number" min="0" name="position" value="{{ old('position', $banner->position ?? 0) }}"></div>
  <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="description" rows="2">{{ old('description', $banner->description) }}</textarea></div>
  <div class="col-md-4"><label class="form-label">Tipo de destaque</label>
    <select class="form-select" name="bannerable_type">
      <option value="">Nenhum (só banner)</option>
      <option value="movie" @selected(old('bannerable_type', $bannerableType) === 'movie')>Filme</option>
      <option value="series" @selected(old('bannerable_type', $bannerableType) === 'series')>Série</option>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Filme/Série vinculado</label>
    <select class="form-select" name="bannerable_id">
      <option value="">Selecione</option>
      <optgroup label="Filmes">
        @foreach($movies as $movie)<option value="{{ $movie->id }}" @selected(old('bannerable_id', $banner->bannerable_id) == $movie->id)>{{ $movie->title }}</option>@endforeach
      </optgroup>
      <optgroup label="Séries">
        @foreach($series as $serie)<option value="{{ $serie->id }}" @selected(old('bannerable_id', $banner->bannerable_id) == $serie->id)>{{ $serie->title }}</option>@endforeach
      </optgroup>
    </select>
  </div>
  <div class="col-md-8"><label class="form-label">Imagem (URL)</label><input class="form-control" name="image_url" value="{{ old('image_url', $banner->image_url) }}"></div>
  <div class="col-md-4"><label class="form-label d-block">Ativo</label><input type="checkbox" name="active" value="1" @checked(old('active', $banner->exists ? $banner->active : true))></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Salvar</button><a class="btn btn-outline-light" href="{{ route('admin.banners.index') }}">Voltar</a></div>
</form>
@endsection
