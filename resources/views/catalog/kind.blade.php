@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">{{ $title }}</h1>
  @if($movies->isEmpty() && $series->isEmpty())
    <x-empty :message="'Nenhum conteúdo de '.mb_strtolower($title).' cadastrado ainda.'" />
  @else
    @if($movies->isNotEmpty())
      <h2 class="h5 mt-4 mb-3">Filmes</h2>
      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
        @foreach($movies as $movie)<div class="col"><x-card :item="$movie" /></div>@endforeach
      </div>
      <div class="mt-4">{{ $movies->links() }}</div>
    @endif
    @if($series->isNotEmpty())
      <h2 class="h5 mt-4 mb-3">Séries</h2>
      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
        @foreach($series as $item)<div class="col"><x-card :item="$item" /></div>@endforeach
      </div>
      <div class="mt-4">{{ $series->links() }}</div>
    @endif
  @endif
</div>
@endsection
