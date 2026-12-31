@extends('layouts.app')
@section('title', 'Histórico')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">Histórico</h1>
  @if($histories->isEmpty())
    <x-empty message="Você ainda não assistiu a nada por aqui." />
  @else
    <div class="d-flex justify-content-end mb-2">
      <form method="post" action="{{ route('history.destroy-all') }}" data-confirm="Limpar todo o histórico?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Limpar histórico</button></form>
    </div>
    <div class="list-group">
      @foreach($histories as $history)
        <div class="card mb-2 p-3">
          <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <div>
              <strong>{{ $history['title'] }}</strong>
              <div class="tv-meta">{{ $history['watched_at'] }} · {{ $history['position_text'] }}</div>
            </div>
            <div class="d-flex gap-2">
              @if($history['has_source'])<a class="btn btn-sm btn-primary" href="{{ $history['play_url'] }}">Continuar</a>@endif
              <form method="post" action="{{ route('history.destroy', $history['id']) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remover</button></form>
            </div>
          </div>
          @if($history['has_duration'])<div class="tv-progress mt-2"><span style="width: {{ $history['percent'] }}%"></span></div>@endif
        </div>
      @endforeach
    </div>
    <div class="mt-4">{{ $histories->links() }}</div>
  @endif
</div>
@endsection
