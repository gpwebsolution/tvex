@extends('layouts.admin')
@section('title', 'Admin')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">Dashboard</h1>
<div class="row g-3 mb-4">
  @foreach($totals as $label => $total)
    <div class="col-6 col-md-4 col-lg-2"><div class="card p-3 h-100"><span class="text-secondary small">{{ $label }}</span><strong class="fs-3">{{ $total }}</strong></div></div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card p-3">
      <h2 class="h5 mb-3">Últimos usuários</h2>
      @forelse($recentUsers as $user)
        <div class="d-flex justify-content-between border-bottom border-secondary py-1">
          <span>{{ $user->name }} <small class="text-secondary">{{ $user->email }}</small></span>
          <span class="tv-meta">{{ $user->role?->label ?? 'Usuário' }} @if($user->blocked_at)· bloqueado @endif</span>
        </div>
      @empty <p class="text-secondary mb-0">Nenhum usuário.</p> @endforelse
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card p-3">
      <h2 class="h5 mb-3">Atividade recente</h2>
      @forelse($recentHistory as $history)
        <div class="d-flex justify-content-between border-bottom border-secondary py-1">
          <span>{{ $history->user?->name ?? 'Usuário' }} · {{ class_basename($history->watchable) }} #{{ $history->watchable_id }}</span>
          <span class="tv-meta">{{ $history->watched_at?->format('d/m H:i') }}</span>
        </div>
      @empty <p class="text-secondary mb-0">Nenhuma atividade registrada.</p> @endforelse
    </div>
  </div>
  <div class="col-12">
    <div class="card p-3">
      <h2 class="h5 mb-3">Mais assistidos</h2>
      <div class="table-responsive"><table class="table tv-table mb-0">
        <thead><tr><th>Conteúdo</th><th>Tipo</th><th>Visualizações</th></tr></thead>
        <tbody>
          @forelse($mostWatched as $row)
            <tr><td>{{ $row->title }}</td><td>{{ $row->type_label }}</td><td>{{ $row->total }}</td></tr>
          @empty <tr><td colspan="3" class="text-secondary">Sem dados.</td></tr> @endforelse
        </tbody>
      </table></div>
    </div>
  </div>
</div>
@endsection
