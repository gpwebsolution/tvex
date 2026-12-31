@extends('layouts.app')
@section('title', $channel->name)
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <a href="{{ route('channels.index') }}" class="d-inline-flex align-items-center gap-1 mb-3"><i data-lucide="arrow-left"></i> TV ao vivo</a>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card p-4">
        <div class="d-flex align-items-center gap-3 mb-3">
          @if($channel->logo_url)<img src="{{ $channel->logo_url }}" alt="{{ $channel->name }}" style="height:64px;object-fit:contain" loading="lazy">@endif
          <div>
            <h1 class="h3 fw-bold mb-1">{{ $channel->name }}</h1>
            <div class="tv-meta">{{ $channel->category?->name }} · {{ $channel->country }} · {{ $channel->language }} · {{ $channel->status === 'online' ? 'Online' : 'Status '.$channel->status }}</div>
          </div>
        </div>
        <p>{{ $channel->description ?: 'Sem descrição cadastrada.' }}</p>
        @if($canPlay)
          <a class="btn btn-primary" href="{{ route('player.channel', $channel) }}"><i data-lucide="play"></i> Assistir ao vivo</a>
        @else
          <span class="btn btn-outline-secondary disabled">Sem fonte autorizada no momento</span>
        @endif
        @auth
          <form method="post" action="{{ route('favorites.store') }}" class="mt-2">
            @csrf<input type="hidden" name="type" value="channel"><input type="hidden" name="id" value="{{ $channel->id }}">
            <button class="btn btn-outline-light btn-sm">Adicionar à minha lista</button>
          </form>
        @endauth
      </div>
    </div>
    <div class="col-lg-4">
      <h2 class="h6 text-secondary mb-2">Trocar de canal</h2>
      @forelse($channels as $item)
        @continue($item->is($channel))
        <a class="d-flex justify-content-between align-items-center p-2 mb-1 card text-white" href="{{ route('channels.show', $item) }}">
          <span>{{ $item->name }}</span>
          <span class="tv-meta">{{ $item->playableSources->isNotEmpty() ? 'Assistir' : 'Info' }}</span>
        </a>
      @empty
        <p class="text-secondary">Nenhum outro canal ativo.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
