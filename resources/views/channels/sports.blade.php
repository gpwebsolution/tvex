@extends('layouts.app')
@section('title', 'Esportes')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">Esportes</h1>
  @if($channels->isEmpty())
    <x-empty message="Nenhum canal de esportes ativo. Cadastre um canal na categoria Esportes no painel admin." />
  @else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      @foreach($channels as $channel)
        <div class="col">
          <div class="card p-3 h-100">
            <a class="fw-semibold text-white" href="{{ route('channels.show', $channel) }}">{{ $channel->name }}</a>
            <span class="tv-meta mb-2">{{ $channel->category?->name }} · {{ $channel->country }}</span>
            @if($channel->playableSources->isNotEmpty())<a class="btn btn-sm btn-primary mt-auto" href="{{ route('player.channel', $channel) }}">Assistir</a>@endif
          </div>
        </div>
      @endforeach
    </div>
    <div class="mt-4">{{ $channels->links() }}</div>
  @endif
</div>
@endsection
