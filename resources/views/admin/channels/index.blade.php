@extends('layouts.admin')
@section('title', 'Canais (admin)')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Canais</h1><a class="btn btn-primary" href="{{ route('admin.channels.create') }}">Novo canal</a></div>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Nome</th><th>Categoria</th><th>Status</th><th>Fontes</th><th>Ativo</th><th></th></tr></thead>
<tbody>@forelse($channels as $channel)
<tr>
  <td>{{ $channel->name }}</td><td>{{ $channel->category?->name }}</td><td>{{ $channel->status }}</td><td>{{ $channel->sources_count }}</td><td>{{ $channel->active ? 'Sim' : 'Não' }}</td>
  <td class="d-flex gap-2 flex-wrap">
    <a class="btn btn-sm btn-outline-light" href="{{ route('admin.channels.edit', $channel) }}">Editar</a>
    <form method="post" action="{{ route('admin.channels.test', $channel) }}">@csrf<button class="btn btn-sm btn-outline-light">Testar</button></form>
    <form method="post" action="{{ route('admin.channels.destroy', $channel) }}" data-confirm="Excluir canal?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form>
  </td>
</tr>
@empty<tr><td colspan="6" class="text-secondary">Nenhum canal cadastrado.</td></tr>@endforelse</tbody></table></div>
{{ $channels->links() }}
@endsection
