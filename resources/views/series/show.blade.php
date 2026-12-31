@extends('layouts.app')
@section('title', $series->title)
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <a href="{{ route('series.index') }}" class="d-inline-flex align-items-center gap-1 mb-3"><i data-lucide="arrow-left"></i> Séries</a>
  @if($series->backdrop_url)<img class="tv-backdrop" src="{{ $series->backdrop_url }}" alt="" loading="lazy">@endif
  <div class="tv-detail">
    <div class="tv-detail-poster">
      @if($series->poster_url)<img src="{{ $series->poster_url }}" alt="{{ $series->title }}" loading="lazy">@else<div class="tv-empty">{{ $series->title }}</div>@endif
    </div>
    <div>
      <h1 class="fw-bold">{{ $series->title }}</h1>
      @if($series->original_title)<p class="text-secondary">Título original: {{ $series->original_title }}</p>@endif
      <div class="tv-meta mb-3">
        @if($series->released_on)<span>{{ $series->released_on->year }}</span>@endif
        @if($series->rating)<span>★ {{ number_format((float) $series->rating, 1) }}</span>@endif
        @if($series->age_rating)<span>{{ $series->age_rating }}</span>@endif
        @if($series->category)<span>{{ $series->category->name }}</span>@endif
      </div>
      @if($series->genres->isNotEmpty())<p class="tv-meta">@foreach($series->genres as $genre)<span class="badge text-bg-secondary">{{ $genre->name }}</span>@endforeach</p>@endif
      <p>{{ $series->overview ?: 'Sinopse não cadastrada.' }}</p>
      @if($firstEpisode)<div class="mb-3"><a class="btn btn-primary btn-lg" href="{{ route('player.episode', $firstEpisode) }}"><i data-lucide="play"></i> Assistir</a></div>@endif
      @auth
        <form method="post" action="{{ route('favorites.store') }}" class="mb-3">
          @csrf<input type="hidden" name="type" value="series"><input type="hidden" name="id" value="{{ $series->id }}">
          <button class="btn btn-outline-light">{{ $favorite ? 'Remover da minha lista' : 'Adicionar à minha lista' }}</button>
        </form>
      @endauth
      @if($series->seasons->isEmpty())
        <x-empty message="Nenhuma temporada cadastrada." />
      @endif
      @foreach($series->seasons as $season)
        <h2 class="h5 mt-4">{{ $season->title ?: 'Temporada '.$season->number }}</h2>
        @forelse($season->episodes as $episode)
          <div class="tv-episode">
            @if($episode->image_url)<img src="{{ $episode->image_url }}" alt="" loading="lazy">@else<div class="tv-empty py-4">Sem imagem</div>@endif
            <div>
              <strong>{{ $episode->number }}. {{ $episode->title }}</strong>
              <div class="tv-meta mb-1">@if($episode->runtime)<span>{{ $episode->runtime }} min</span>@endif</div>
              <p class="small text-secondary mb-0">{{ $episode->overview ?: 'Sem descrição.' }}</p>
            </div>
            <div class="ep-actions">
              @if($episode->playableSources->isNotEmpty())<a class="btn btn-primary btn-sm" href="{{ route('player.episode', $episode) }}"><i data-lucide="play"></i> Assistir</a>@endif
            </div>
          </div>
        @empty
          <p class="text-secondary">Nenhum episódio nesta temporada.</p>
        @endforelse
      @endforeach
    </div>
  </div>
</div>
@endsection
