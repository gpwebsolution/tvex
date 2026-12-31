@extends('layouts.app')
@section('title', isset($profile) ? 'Editar perfil' : 'Novo perfil')
@section('content')
<div class="container py-4" style="max-width:640px">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h2 fw-bold mb-0">{{ isset($profile) ? 'Editar perfil' : 'Novo perfil' }}</h1>
    <a href="{{ route('profiles.index') }}">Voltar</a>
  </div>
  <div class="tv-panel p-4">
    <form method="post" action="{{ isset($profile) ? route('profiles.update', $profile) : route('profiles.store') }}" enctype="multipart/form-data">
      @csrf
      @isset($profile)@method('PUT')@endisset
      <div class="mb-3">
        <label class="form-label" for="name">Nome do perfil</label>
        <input class="form-control" id="name" name="name" maxlength="60" value="{{ old('name', $profile->name ?? '') }}" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="avatar">Foto do perfil (opcional)</label>
        @isset($profile)
          @if($profile->avatarUrl())
            <div class="mb-2"><img src="{{ $profile->avatarUrl() }}" alt="Avatar de {{ $profile->name }}" class="rounded-circle" style="width:72px;height:72px;object-fit:cover"></div>
            <div class="form-check mb-2">
              <input class="form-check-input" id="remove_avatar" name="remove_avatar" type="checkbox" value="1">
              <label class="form-check-label" for="remove_avatar">Remover foto atual</label>
            </div>
          @endif
        @endisset
        <input class="form-control" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
        <div class="form-text">JPG, PNG ou WebP, até 2 MB.</div>
      </div>
      <div class="form-check mb-3">
        <input type="hidden" name="is_kids" value="0">
        <input class="form-check-input" id="is_kids" name="is_kids" type="checkbox" value="1" @checked(old('is_kids', $profile->is_kids ?? false))>
        <label class="form-check-label" for="is_kids">Perfil infantil (exibe apenas conteúdo com classificação Livre ou 10 anos)</label>
      </div>
      <div class="mb-3">
        <label class="form-label" for="pin">PIN de proteção (opcional)</label>
        <input class="form-control" id="pin" name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="new-password" placeholder="{{ isset($profile) && $profile->hasPin() ? 'Deixe em branco para manter o PIN atual' : '4 a 6 dígitos' }}">
        <div class="form-text">O PIN é armazenado com hash e exigido ao entrar no perfil. Após 5 tentativas erradas, o perfil fica bloqueado por 15 minutos.</div>
        @isset($profile)
          @if($profile->hasPin())
            <div class="form-check mt-2">
              <input class="form-check-input" id="remove_pin" name="remove_pin" type="checkbox" value="1">
              <label class="form-check-label" for="remove_pin">Remover PIN</label>
            </div>
          @endif
        @endisset
      </div>
      <button class="btn btn-primary w-100">{{ isset($profile) ? 'Salvar perfil' : 'Criar perfil' }}</button>
    </form>
  </div>
</div>
@endsection
