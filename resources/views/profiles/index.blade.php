@extends('layouts.app')
@section('title', 'Quem está assistindo?')
@section('content')
<div class="container py-5">
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
      <h1 class="h2 fw-bold mb-1">Quem está assistindo?</h1>
      <p class="text-secondary mb-0">Escolha um perfil para continuar. Favoritos, histórico e recomendações ficam separados por perfil.</p>
    </div>
    @if($profiles->count() < $maxProfiles)
      <a class="btn btn-primary" href="{{ route('profiles.create') }}">Novo perfil</a>
    @endif
  </div>

  <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4">
    @foreach($profiles as $profile)
      <div class="col">
        <article class="tv-panel h-100 p-3 d-flex flex-column">
          <div class="text-center mb-3">
            @if($profile->avatarUrl())
              <img src="{{ $profile->avatarUrl() }}" alt="Avatar de {{ $profile->name }}" class="rounded-circle mx-auto d-block" style="width:88px;height:88px;object-fit:cover">
            @else
              <span class="rounded-circle mx-auto d-flex align-items-center justify-content-center bg-primary text-white fw-bold fs-3" style="width:88px;height:88px" aria-hidden="true">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</span>
            @endif
            <h2 class="h5 fw-bold mt-3 mb-1">{{ $profile->name }}</h2>
            <div class="d-flex justify-content-center gap-1 flex-wrap">
              @if($profile->is_main)<span class="badge text-bg-secondary">Principal</span>@endif
              @if($profile->is_kids)<span class="badge text-bg-info">Infantil</span>@endif
              @if($profile->hasPin())<span class="badge text-bg-warning">PIN</span>@endif
              @if((int) $activeProfileId === (int) $profile->id)<span class="badge text-bg-success">Ativo</span>@endif
            </div>
          </div>

          <form method="post" action="{{ route('profiles.select', $profile) }}" class="mt-auto">
            @csrf
            @if($profile->hasPin())
              <label class="form-label small" for="pin-{{ $profile->id }}">PIN de {{ $profile->name }}</label>
              <input class="form-control form-control-sm mb-2" id="pin-{{ $profile->id }}" name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="off" required>
            @endif
            <button class="btn btn-primary w-100">Entrar</button>
          </form>
          <div class="d-flex gap-2 mt-2">
            <a class="btn btn-sm btn-outline-light flex-grow-1" href="{{ route('profiles.edit', $profile) }}">Editar</a>
            @if($profiles->count() > 1)
              <form method="post" action="{{ route('profiles.destroy', $profile) }}" data-confirm="Excluir o perfil {{ $profile->name }} e seus favoritos e histórico?">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Excluir</button>
              </form>
            @endif
          </div>
        </article>
      </div>
    @endforeach
  </div>

  @if($profiles->count() >= $maxProfiles)
    <p class="text-secondary small mt-4 mb-0">Limite de {{ $maxProfiles }} perfis atingido. Exclua um perfil para criar outro.</p>
  @endif
</div>
@endsection
