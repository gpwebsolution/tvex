@extends('layouts.admin')
@section('title', 'Editar usuário')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">Editar usuário</h1>
<form method="post" action="{{ route('admin.users.update', $user) }}" class="card p-4" style="max-width:720px">
  @csrf @method('PUT')
  <input type="hidden" name="redirect_to_index" value="1">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="name">Nome</label><input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div class="col-md-6"><label class="form-label" for="role_id">Papel</label>
      <select class="form-select" id="role_id" name="role_id">
        <option value="">Usuário</option>
        @foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->label }}</option>@endforeach
      </select>
    </div>
    <div class="col-md-6"><label class="form-label d-block">Bloqueio</label><input type="hidden" name="blocked" value="0"><input type="checkbox" name="blocked" value="1" @checked(old('blocked', (bool) $user->blocked_at))> Conta bloqueada</div>
    <div class="col-md-6"><label class="form-label" for="password">Nova senha (opcional)</label><input class="form-control" id="password" type="password" name="password" autocomplete="new-password"></div>
    <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirme a nova senha</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
  </div>
  <div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Salvar</button><a class="btn btn-outline-light" href="{{ route('admin.users.index') }}">Voltar</a></div>
</form>
@endsection
