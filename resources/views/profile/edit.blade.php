@extends('layouts.app')
@section('title', 'Perfil')
@section('content')
<div class="tv-panel">
  <h1 class="h3 mb-4">Meu perfil</h1>
  <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="mb-3">
      <label class="form-label" for="name">Nome</label>
      <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
    </div>
    <div class="mb-3">
      <label class="form-label" for="email">E-mail</label>
      <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
    </div>
    <div class="mb-3">
      <label class="form-label" for="avatar">Foto</label>
      @if($user->avatarUrl())<div class="mb-2"><img src="{{ $user->avatarUrl() }}" alt="Foto de {{ $user->name }}" style="width:72px;height:72px;object-fit:cover;border-radius:50%"></div>@endif
      <input class="form-control" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
      <div class="form-text">JPG, PNG ou WebP, até 2 MB.</div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="password">Nova senha (opcional)</label>
      <input class="form-control" id="password" type="password" name="password" autocomplete="new-password">
    </div>
    <div class="mb-3">
      <label class="form-label" for="password_confirmation">Confirme a nova senha</label>
      <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100">Salvar alterações</button>
  </form>
  <hr class="my-4">
  <h2 class="h5 text-danger">Excluir conta</h2>
  <p class="small text-secondary">Remove seus dados, favoritos e histórico. Esta ação não pode ser desfeita.</p>
  <form method="post" action="{{ route('profile.destroy') }}" data-confirm="Excluir sua conta e todos os dados? Esta ação não pode ser desfeita.">
    @csrf @method('DELETE')
    <label class="form-label" for="delete-password">Confirme sua senha</label>
    <input class="form-control mb-2" id="delete-password" type="password" name="password" required>
    <button class="btn btn-outline-danger w-100">Excluir minha conta</button>
  </form>
</div>
@endsection
