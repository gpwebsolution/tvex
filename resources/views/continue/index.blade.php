@extends('layouts.app')
@section('title', 'Continuar assistindo')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="h2 fw-bold mb-1">Continuar assistindo</h1>
      <p class="text-secondary mb-0">Retome de onde parou no seu celular, computador ou TV.</p>
    </div>
    <a href="{{ route('history.index') }}">Ver histórico completo</a>
  </div>
  @if($items->isEmpty())
    <x-empty message="Nada em andamento por aqui. Comece a assistir a um filme ou episódio e ele aparecerá nesta lista." />
  @else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      @foreach($items as $item)
        <div class="col">
          <article class="card tv-continue-tile h-100 overflow-hidden">
            <a class="tv-card" href="{{ $item['url'] }}" aria-label="{{ $item['title'] }} — continuar">
              <div class="poster">
                @if($item['poster'])<img src="{{ $item['poster'] }}" alt="{{ $item['title'] }}" loading="lazy">@else<span class="tv-placeholder">{{ mb_strtoupper(mb_substr($item['title'], 0, 2)) }}</span>@endif
                <span class="tv-play"><i data-lucide="play"></i></span>
              </div>
            </a>
            <div class="p-3 d-flex flex-column flex-grow-1">
              <strong class="text-truncate" title="{{ $item['title'] }}">{{ $item['title'] }}</strong>
              <span class="tv-meta mb-2 text-truncate">{{ $item['subtitle'] }}</span>
              <div class="tv-progress" aria-label="{{ $item['percent'] }}% assistido"><span style="width: {{ $item['percent'] }}%"></span></div>
              <span class="tv-meta mt-1">{{ $item['remaining_text'] }}</span>
              <div class="d-flex gap-2 mt-auto pt-3">
                <a class="btn btn-sm btn-primary flex-grow-1" href="{{ $item['url'] }}">Continuar</a>
                <form method="post" action="{{ route('history.destroy', $item['history_id']) }}">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger" aria-label="Remover {{ $item['title'] }} de continuar assistindo" title="Remover">Remover</button>
                </form>
              </div>
            </div>
          </article>
        </div>
      @endforeach
    </div>
  @endif
</div>
@endsection
