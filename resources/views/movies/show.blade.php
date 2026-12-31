@extends('layouts.app')
@section('title', $movie->title)
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <a href="{{ route('movies.index') }}" class="d-inline-flex align-items-center gap-1 mb-3"><i data-lucide="arrow-left"></i> Filmes</a>
  @if($movie->backdrop_url)<img class="tv-backdrop" src="{{ $movie->backdrop_url }}" alt="" loading="lazy">@endif
  <div class="tv-detail">
    <div class="tv-detail-poster">
      @if($movie->poster_url)<img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" loading="lazy">@else<div class="tv-empty">{{ $movie->title }}</div>@endif
    </div>
    <div>
      <h1 class="fw-bold">{{ $movie->title }}</h1>
      @if($movie->original_title)<p class="text-secondary">Título original: {{ $movie->original_title }}</p>@endif
      <div class="tv-meta mb-3">
        @if($movie->released_on)<span>{{ $movie->released_on->format('Y') }}</span>@endif
        @if($movie->runtime)<span>{{ $movie->runtime }} min</span>@endif
        @if($movie->rating)<span>★ {{ number_format((float) $movie->rating, 1) }}</span>@endif
        @if($movie->age_rating)<span>{{ $movie->age_rating }}</span>@endif
        @if($movie->category)<span>{{ $movie->category->name }}</span>@endif
      </div>
      @if($movie->genres->isNotEmpty())<p class="tv-meta">@foreach($movie->genres as $genre)<span class="badge text-bg-secondary">{{ $genre->name }}</span>@endforeach</p>@endif
      <p>{{ $movie->overview ?: 'Sinopse não cadastrada.' }}</p>
      @if(!empty($movie->credits['director']))<p><strong>Direção:</strong> {{ $movie->credits['director'] }}</p>@endif
      @if(!empty($movie->credits['cast']))<p><strong>Elenco:</strong> {{ implode(', ', (array) $movie->credits['cast']) }}</p>@endif
      <div class="d-flex gap-2 flex-wrap my-3">
        @if($canPlay)
          <a class="btn btn-primary btn-lg" href="{{ route('player.movie', $movie) }}"><i data-lucide="play"></i> {{ $history ? 'Continuar' : 'Assistir' }}</a>
        @else
          <span class="btn btn-outline-secondary disabled" aria-disabled="true">Sem fonte autorizada</span>
        @endif
        @auth
          <form method="post" action="{{ route('favorites.store') }}">
            @csrf<input type="hidden" name="type" value="movie"><input type="hidden" name="id" value="{{ $movie->id }}">
            <button class="btn btn-outline-light">{{ $favorite ? 'Remover da minha lista' : 'Adicionar à minha lista' }}</button>
          </form>
        @endauth
      </div>
      @if($movie->trailer_url)
        <h2 class="h5 mt-4">Trailer</h2>
        <div class="ratio ratio-16x9" style="max-width:720px"><iframe src="{{ $movie->trailer_url }}" title="Trailer de {{ $movie->title }}" allowfullscreen loading="lazy"></iframe></div>
      @endif
    </div>
  </div>
</div>
@endsection
