@extends('layouts.admin')
@section('title', 'Banners')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 fw-bold mb-0">Banners</h1><a class="btn btn-primary" href="{{ route('admin.banners.create') }}">Novo banner</a></div>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Título</th><th>Posição</th><th>Ativo</th><th></th></tr></thead>
<tbody>@forelse($banners as $banner)
<tr><td>{{ $banner->title }}</td><td>{{ $banner->position }}</td><td>{{ $banner->active ? 'Sim' : 'Não' }}</td>
<td class="d-flex gap-2"><a class="btn btn-sm btn-outline-light" href="{{ route('admin.banners.edit', $banner) }}">Editar</a><form method="post" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="Excluir banner?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form></td></tr>
@empty<tr><td colspan="4" class="text-secondary">Nenhum banner cadastrado.</td></tr>@endforelse</tbody></table></div>
{{ $banners->links() }}
@endsection
