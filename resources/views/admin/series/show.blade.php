@extends('layouts.admin')
@section('title', 'Temporadas de '.$series->title)
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">{{ $series->title }}</h1><a class="btn btn-outline-light" href="{{ route('admin.series.index') }}">Voltar</a></div>
<form method="post" action="{{ route('admin.seasons.store', $series) }}" class="card p-3 mb-4">
  @csrf
  <h2 class="h6">Nova temporada</h2>
  <div class="d-flex flex-wrap gap-2 mt-2">
    <input class="form-control w-auto" type="number" name="number" min="1" placeholder="Número" required>
    <input class="form-control w-auto" name="title" placeholder="Título (opcional)">
    <button class="btn btn-primary">Adicionar</button>
  </div>
</form>
@forelse($series->seasons as $season)
  <div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <form method="post" action="{{ route('admin.seasons.update', $season) }}" class="d-flex flex-wrap gap-2">@csrf @method('PUT')
        <input class="form-control w-auto" type="number" name="number" value="{{ $season->number }}" min="1" required aria-label="Número da temporada">
        <input class="form-control w-auto" name="title" value="{{ $season->title }}" placeholder="Título" aria-label="Título da temporada">
        <button class="btn btn-sm btn-primary">Salvar temporada</button>
      </form>
      <form method="post" action="{{ route('admin.seasons.destroy', $season) }}" data-confirm="Excluir temporada e episódios?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir temporada</button></form>
    </div>
    <hr>
    <form method="post" action="{{ route('admin.episodes.store', $season) }}" class="row g-2 mb-3">@csrf
      <div class="col-md-1"><input class="form-control" type="number" name="number" placeholder="Nº" min="0" required></div>
      <div class="col-md-3"><input class="form-control" name="title" placeholder="Título do episódio" required></div>
      <div class="col-md-2"><input class="form-control" type="number" name="runtime" placeholder="Min" min="0"></div>
      <div class="col-md-3"><input class="form-control" name="image_url" placeholder="Imagem (URL)"></div>
      <div class="col-md-2"><input class="form-control" name="overview" placeholder="Descrição"></div>
      <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">+</button></div>
    </form>
    @forelse($season->episodes as $episode)
      <div class="tv-episode">
        <div><strong>{{ $episode->number }}. {{ $episode->title }}</strong><div class="tv-meta">{{ $episode->runtime ? $episode->runtime.' min' : '' }}</div></div>
        <div class="small text-secondary">{{ $episode->overview }}</div>
        <div class="d-flex gap-2">
          <form method="post" action="{{ route('admin.episodes.destroy', $episode) }}" data-confirm="Excluir episódio?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form>
        </div>
        <details class="small mt-2">
          <summary>Editar episódio</summary>
          <form method="post" action="{{ route('admin.episodes.update', $episode) }}" class="row g-2 mt-1">
            @csrf @method('PUT')
            <div class="col-md-1"><input class="form-control form-control-sm" type="number" name="number" value="{{ $episode->number }}" min="0" required aria-label="Número"></div>
            <div class="col-md-3"><input class="form-control form-control-sm" name="title" value="{{ $episode->title }}" required aria-label="Título"></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="number" name="runtime" value="{{ $episode->runtime }}" min="0" aria-label="Duração"></div>
            <div class="col-md-3"><input class="form-control form-control-sm" name="image_url" value="{{ $episode->image_url }}" aria-label="Imagem"></div>
            <div class="col-md-2"><input class="form-control form-control-sm" name="overview" value="{{ $episode->overview }}" aria-label="Descrição"></div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Salvar</button></div>
          </form>
        </details>
      </div>
    @empty <p class="text-secondary small mb-0">Nenhum episódio nesta temporada.</p> @endforelse
  </div>
@empty <x-empty message="Nenhuma temporada cadastrada." /> @endforelse
@endsection
