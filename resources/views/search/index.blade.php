@extends('layouts.app')
@section('title', 'Pesquisa')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <h1 class="h2 fw-bold mb-3">Pesquisa</h1>
  <form method="get" action="{{ route('search') }}" class="d-flex gap-2 mb-4" role="search">
    <input class="form-control" type="search" name="q" value="{{ $term }}" placeholder="Filmes, séries, canais, atores, diretores..." aria-label="Pesquisar">
    <button class="btn btn-primary">Pesquisar</button>
  </form>
  @if(mb_strlen($term) < 2)
    <x-empty message="Digite pelo menos 2 caracteres para pesquisar." />
  @elseif(! $hasResults)
    <x-empty :message="'Nenhum resultado para “'.$term.'”.'" />
  @else
    @if($people->isNotEmpty())
      <h2 class="h5 mt-4 mb-2">Atores e diretores</h2>
      <div class="d-flex flex-wrap gap-2">
        @foreach($people as $person)
          <a class="btn btn-sm btn-outline-light" href="{{ route('search', ['q' => $person['name']]) }}">{{ $person['name'] }} <span class="text-secondary">· {{ $person['role'] }}</span></a>
        @endforeach
      </div>
    @endif
    @foreach($groups as $group)
      @if($group['items']->isNotEmpty())
        <h2 class="h5 mt-4 mb-2">{{ $group['title'] }}</h2>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
          @foreach($group['items'] as $item)<div class="col"><x-card :item="$item" /></div>@endforeach
        </div>
        <div class="mt-4">{{ $group['items']->links() }}</div>
      @endif
    @endforeach
  @endif
</div>
@endsection
