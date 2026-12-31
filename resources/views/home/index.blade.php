@extends('layouts.app')
@section('content')
<section class="tv-hero">
  @if ($banner?->image_url)<img src="{{ $banner->image_url }}" alt="" fetchpriority="high">@endif
  <div class="tv-hero-text">
    <h1>{{ $banner?->title ?? 'Sua programação começa aqui' }}</h1>
    <p>{{ $banner?->description ?? 'Filmes, séries, desenhos, documentários e TV ao vivo em um só lugar. O catálogo aparece aqui assim que as fontes autorizadas forem cadastradas.' }}</p>
    <div class="tv-meta mb-3">
      @if($bannerItem instanceof \App\Models\Movie || $bannerItem instanceof \App\Models\Series)
        @if($bannerItem->released_on)<span>{{ $bannerItem->released_on->year }}</span>@endif
        @if($bannerItem->rating)<span>★ {{ number_format((float) $bannerItem->rating, 1) }}</span>@endif
        @if($bannerItem->age_rating)<span>{{ $bannerItem->age_rating }}</span>@endif
        @foreach($bannerItem->genres->take(2) as $genre)<span>{{ $genre->name }}</span>@endforeach
      @endif
    </div>
    <div class="d-flex gap-2 flex-wrap">
      @if($bannerPlay)<a class="btn btn-primary btn-lg" href="{{ $bannerPlay }}"><i data-lucide="play"></i> Assistir</a>@endif
      @if($bannerUrl)<a class="btn btn-outline-light btn-lg" href="{{ $bannerUrl }}">Mais informações</a>@endif
      @guest @if(!$bannerUrl)<a class="btn btn-primary btn-lg" href="{{ route('register') }}">Criar conta</a>@endif @endguest
    </div>
  </div>
</section>
<div class="container-fluid px-3 px-lg-4">
  @if($continueWatching->isNotEmpty())
    @include('home._continue', ['items' => $continueWatching])
  @endif
  @forelse($sections as $title => $items)
    <x-carousel :title="$title" :items="$items" />
  @empty
    <div class="tv-section"><x-empty message="O catálogo ainda está vazio. Cadastre filmes, séries e canais no painel admin ou importe pelos serviços autorizados." /></div>
  @endforelse
  @if($sportsChannels->isNotEmpty())
    <section class="tv-section">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="tv-section-title">Esportes ao vivo</h2>
        <a href="{{ route('sports.index') }}">Ver todos</a>
      </div>
      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
        @foreach($sportsChannels as $channel)
          <div class="col"><x-card :item="$channel" /></div>
        @endforeach
      </div>
    </section>
  @endif
  @if($channels->isNotEmpty())
    <section class="tv-section">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="tv-section-title">TV ao vivo</h2>
        <a href="{{ route('channels.index') }}">Ver todos</a>
      </div>
      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
        @foreach($channels as $channel)
          <div class="col"><x-card :item="$channel" /></div>
        @endforeach
      </div>
    </section>
  @endif
</div>
@endsection
