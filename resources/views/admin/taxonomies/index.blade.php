@extends('layouts.admin')
@section('title', $title)
@section('admin-content')
<h1 class="h3 fw-bold mb-3">{{ $title }}</h1>
<form method="post" action="{{ route('admin.taxonomies.store', $type) }}" class="card p-3 mb-4">
  @csrf
  <div class="d-flex flex-wrap gap-2">
    <input class="form-control w-auto" name="name" placeholder="Nome" required>
    <input class="form-control w-auto" name="slug" placeholder="Slug (opcional)">
    <button class="btn btn-primary">Adicionar</button>
  </div>
</form>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Nome</th><th>Slug</th><th></th></tr></thead>
<tbody>@forelse($items as $item)
<tr>
  <td><form method="post" action="{{ route('admin.taxonomies.update', [$type, $item->id]) }}" class="d-flex gap-2">@csrf @method('PUT')<input class="form-control form-control-sm w-auto" name="name" value="{{ $item->name }}" required><input class="form-control form-control-sm w-auto" name="slug" value="{{ $item->slug }}" required><button class="btn btn-sm btn-primary">Salvar</button></form></td>
  <td>{{ $item->slug }}</td>
  <td><form method="post" action="{{ route('admin.taxonomies.destroy', [$type, $item->id]) }}" data-confirm="Excluir item?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td>
</tr>
@empty<tr><td colspan="3" class="text-secondary">Nenhum item cadastrado.</td></tr>@endforelse
</tbody></table></div>
{{ $items->links() }}
@endsection
