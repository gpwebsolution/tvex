@extends('layouts.app')
@section('title', 'TV ao vivo')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-2">TV ao vivo</h1>
  <p class="text-secondary">Canais gratuitos e autorizados por categoria.</p>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm {{ empty($selectedCategory) ? 'btn-primary' : 'btn-outline-light' }}" href="{{ route('channels.index') }}">Todos</a>
    @foreach($categories as $category)
      <a class="btn btn-sm {{ $selectedCategory === $category->slug ? 'btn-primary' : 'btn-outline-light' }}" href="{{ route('channels.index', ['category' => $category->slug]) }}">{{ $category->name }} ({{ $category->channels_count }})</a>
    @endforeach
  </div>
  @if($channels->isEmpty())
    <x-empty message="Nenhum canal ativo cadastrado. O admin pode adicionar canais e fontes autorizadas." />
  @else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mt-3">
      @foreach($channels as $channel)
        <div class="col">
          <div class="card p-3 h-100">
            @if($channel->logo_url)<img src="{{ $channel->logo_url }}" alt="{{ $channel->name }}" class="mb-2" style="height:56px;object-fit:contain" loading="lazy">@endif
            <a class="fw-semibold text-white" href="{{ route('channels.show', $channel) }}">{{ $channel->name }}</a>
            <span class="tv-meta mb-2">{{ $channel->category?->name }} · {{ $channel->country }} · {{ $channel->language }}</span>
            <span class="tv-meta mb-2">Status: {{ $channel->status === 'online' ? 'Online' : ($channel->status === 'offline' ? 'Offline' : 'Não verificado') }}</span>
            <div class="d-flex gap-2 mt-auto">
              <a class="btn btn-sm btn-outline-light" href="{{ route('channels.show', $channel) }}">Detalhes</a>
              @if($channel->playableSources->isNotEmpty())<a class="btn btn-sm btn-primary" href="{{ route('player.channel', $channel) }}">Assistir</a>@endif
            </div>
          </div>
        </div>
      @endforeach
    </div>
    <div class="mt-4">{{ $channels->links() }}</div>
  @endif
</div>
@endsection
