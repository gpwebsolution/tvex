@extends('layouts.app')
@section('title', 'Minha lista')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">Minha lista</h1>
  @if($favorites->isEmpty())
    <x-empty message="Sua lista está vazia. Adicione filmes, séries e canais pelo botão Minha lista." />
  @else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      @foreach($favorites as $favorite)
        <div class="col">
          <x-card :item="$favorite->watchable" />
          <form method="post" action="{{ route('favorites.destroy', $favorite) }}" class="mt-1">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger w-100">Remover</button>
          </form>
        </div>
      @endforeach
    </div>
    <div class="mt-4">{{ $favorites->links() }}</div>
  @endif
</div>
@endsection
