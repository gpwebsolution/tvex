@extends('layouts.app')
@section('title', 'Filmes')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">Filmes</h1>
  <form method="get" class="row g-2 mb-4" role="search">
    <div class="col-12 col-md-4"><input class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Buscar filme..." aria-label="Buscar filme"></div>
    <div class="col-6 col-md-2">
      <select class="form-select" name="genre" aria-label="Gênero">
        <option value="">Todos os gêneros</option>
        @foreach($genres as $genre)<option value="{{ $genre->id }}" @selected(($filters['genre'] ?? '') == $genre->id)>{{ $genre->name }}</option>@endforeach
      </select>
    </div>
    <div class="col-6 col-md-2"><input class="form-control" type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="Ano" aria-label="Ano" min="1900" max="2100"></div>
    <div class="col-6 col-md-2">
      <select class="form-select" name="rating" aria-label="Nota mínima">
        <option value="">Qualquer nota</option>
        @foreach([5,6,7,8,9] as $r)<option value="{{ $r }}" @selected(($filters['rating'] ?? '') == $r)>{{ $r }}+</option>@endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select class="form-select" name="sort" aria-label="Ordenar">
        @foreach(['recent'=>'Mais recentes','rating'=>'Melhor avaliados','title'=>'Título','oldest'=>'Mais antigos'] as $value => $label)
          <option value="{{ $value }}" @selected(($filters['sort'] ?? 'recent') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-12"><button class="btn btn-primary">Filtrar</button> <a class="btn btn-outline-light" href="{{ route('movies.index') }}">Limpar</a></div>
  </form>
  @if($movies->isEmpty())
    <x-empty message="Nenhum filme encontrado com esses filtros." />
  @else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      @foreach($movies as $movie)<div class="col"><x-card :item="$movie" /></div>@endforeach
    </div>
    <div class="mt-4">{{ $movies->links() }}</div>
  @endif
</div>
@endsection
