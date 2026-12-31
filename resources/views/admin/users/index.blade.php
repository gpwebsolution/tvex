@extends('layouts.admin')
@section('title', 'Usuários')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">Usuários</h1>
<form method="get" class="d-flex gap-2 mb-3" role="search"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Nome ou e-mail"><button class="btn btn-primary">Buscar</button></form>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Nome</th><th>E-mail</th><th>Papel / bloqueio</th><th></th></tr></thead>
<tbody>
@forelse($users as $user)
<tr>
  <td>{{ $user->name }}</td>
  <td>{{ $user->email }}</td>
  <td>
    <form method="post" action="{{ route('admin.users.update', $user) }}" class="d-flex flex-wrap gap-2 align-items-center">
      @csrf @method('PUT')
      <select class="form-select form-select-sm w-auto" name="role_id" aria-label="Papel">
        <option value="">Usuário</option>
        @foreach($roles as $role)<option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->label }}</option>@endforeach
      </select>
      <label class="d-inline-flex align-items-center gap-1 small"><input type="hidden" name="blocked" value="0"><input type="checkbox" name="blocked" value="1" @checked($user->blocked_at)> Bloqueado</label>
      <button class="btn btn-sm btn-primary">Salvar</button>
    </form>
  </td>
  <td>
    @if($user->id !== auth()->id())
      <a class="btn btn-sm btn-outline-light" href="{{ route('admin.users.edit', $user) }}">Editar</a>
      <form method="post" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Excluir este usuário?" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form>
    @endif
  </td>
</tr>
@empty<tr><td colspan="4" class="text-secondary">Nenhum usuário encontrado.</td></tr>@endforelse
</tbody></table></div>
{{ $users->links() }}
@endsection
