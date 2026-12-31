@extends('layouts.admin')
@section('title', 'Fontes de mídia')
@section('admin-content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 fw-bold mb-0">Fontes de mídia</h1>
  <form method="post" action="{{ route('admin.sources.test-all') }}">@csrf<button class="btn btn-outline-light">Testar todas</button></form>
</div>
<form method="post" action="{{ route('admin.sources.store') }}" class="card p-3 mb-4">
  @csrf
  <h2 class="h6 mb-1">Nova fonte (fica pendente até testar)</h2>
  <p class="text-secondary small mb-3">Preencha a ficha de autorização: sem detentor, tipo de licença, prova e territórios a fonte não reproduz.</p>
  <div class="row g-2">
    <div class="col-md-2"><label class="form-label small">Conteúdo</label><select class="form-select" name="playable_type" required><option value="movie">Filme</option><option value="episode">Episódio</option><option value="channel">Canal</option></select></div>
    <div class="col-md-1"><label class="form-label small">ID</label><input class="form-control" type="number" name="playable_id" placeholder="ID" min="1" required></div>
    <div class="col-md-5"><label class="form-label small">URL</label><input class="form-control" name="url" value="{{ old('url') }}" placeholder="URL http/https" required></div>
    <div class="col-md-2"><label class="form-label small">Formato</label><select class="form-select" name="format"><option value="hls">HLS</option><option value="mp4">MP4</option><option value="webm">WebM</option></select></div>
    <div class="col-md-2"><label class="form-label small">Prioridade</label><input class="form-control" type="number" name="priority" min="0" max="1000" value="{{ old('priority', 0) }}"></div>
    <div class="col-md-2"><label class="form-label small">Tipo de licença</label><select class="form-select" name="license_type" required>@foreach(\App\Http\Controllers\Admin\MediaSourceController::LICENSE_TYPES as $value => $label)<option value="{{ $value }}" @selected(old('license_type') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label small">Licença registrada (resumo)</label><input class="form-control" name="license" value="{{ old('license') }}" placeholder="Licença/detentor" required></div>
    <div class="col-md-4"><label class="form-label small">Detentor dos direitos</label><input class="form-control" name="rights_holder" value="{{ old('rights_holder') }}" required></div>
    <div class="col-md-4"><label class="form-label small">Prova da licença (URL)</label><input class="form-control" name="rights_url" value="{{ old('rights_url') }}" type="url" required></div>
    <div class="col-md-4"><label class="form-label small">Territórios permitidos</label><input class="form-control" name="territories" value="{{ old('territories') }}" placeholder="Brasil, mundo..." required></div>
    <div class="col-md-3"><label class="form-label small">Validade (opcional)</label><input class="form-control" name="valid_until" value="{{ old('valid_until') }}" type="date"></div>
    <div class="col-md-5"><label class="form-label small">Legendas (lang|Rótulo|URL por linha ou JSON)</label><input class="form-control" name="subtitles" value="{{ old('subtitles') }}"></div>
    <div class="col-md-2 d-flex align-items-end"><label class="small"><input type="checkbox" name="active" value="1" checked> Ativa</label></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Cadastrar fonte</button></div>
  </div>
  <div class="form-text mt-2">A fonte só toca após verificação de disponibilidade e com a ficha de autorização completa. Maior prioridade é testada primeiro.</div>
</form>
<div class="table-responsive"><table class="table tv-table">
<thead><tr><th>Conteúdo</th><th>Prioridade</th><th>URL</th><th>Licença</th><th>Detentor</th><th>Prova</th><th>Territórios</th><th>Validade</th><th>Status</th><th>Último teste</th><th>Ativa</th><th></th></tr></thead>
<tbody>@forelse($sources as $source)
<tr>
  <td>{{ class_basename($source->playable_type) }} #{{ $source->playable_id }}</td>
  <td>{{ $source->priority }}</td>
  <td class="text-truncate" style="max-width:180px">{{ $source->url }}</td>
  <td>{{ $source->license }}<br><small class="text-secondary">{{ \App\Http\Controllers\Admin\MediaSourceController::LICENSE_TYPES[$source->license_type] ?? $source->license_type }}</small></td>
  <td>{{ $source->rights_holder ?: '—' }}</td>
  <td>@if($source->rights_url)<a href="{{ $source->rights_url }}" target="_blank" rel="noopener">Ver prova</a>@else — @endif</td>
  <td>{{ $source->territories ?: '—' }}</td>
  <td>{{ $source->valid_until?->format('d/m/Y') ?? 'Sem prazo' }}</td>
  <td>
    <span class="{{ $source->statusClass() }}">{{ $source->statusLabel() }}</span>
    @if($source->consecutive_failures > 0)<br><small class="text-secondary">Falhas seguidas: {{ $source->consecutive_failures }}</small>@endif
    @if($source->httpMixedContentWarning())<br><small class="text-warning">{{ $source->httpMixedContentWarning() }}</small>@endif
    @if($source->last_test_warning)<br><small class="text-warning">{{ $source->last_test_warning }}</small>@endif
  </td>
  <td>
    {{ $source->last_tested_at?->format('d/m/Y H:i') ?? 'Nunca testada' }}
    @if($source->last_test_error)<br><small class="text-danger">{{ $source->last_test_error }}</small>@endif
    @if($source->verified_at)<br><small class="text-secondary">Verificada em {{ $source->verified_at->format('d/m/Y H:i') }} {{ $source->verifiedBy?->name ? '· '.$source->verifiedBy->name : '' }}</small>@endif
  </td>
  <td>{{ $source->active ? 'Sim' : 'Não' }}</td>
  <td class="d-flex gap-1 flex-wrap">
    <a class="btn btn-sm btn-outline-light" href="{{ route('admin.sources.edit', $source) }}">Editar</a>
    <form method="post" action="{{ route('admin.sources.test', $source) }}">@csrf<button class="btn btn-sm btn-outline-light">Testar</button></form>
    <form method="post" action="{{ route('admin.sources.destroy', $source) }}" data-confirm="Excluir fonte?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form>
  </td>
</tr>
@empty<tr><td colspan="12" class="text-secondary">Nenhuma fonte cadastrada.</td></tr>@endforelse</tbody></table></div>
{{ $sources->links() }}
@endsection
