@extends('layouts.admin')
@section('title', 'Editar fonte')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">Editar fonte</h1>
@if($source->httpMixedContentWarning())
  <div class="alert alert-warning">{{ $source->httpMixedContentWarning() }}</div>
@endif
<div class="card p-3 mb-3">
  <div class="d-flex flex-wrap gap-3">
    <div><strong>Status:</strong> <span class="{{ $source->statusClass() }}">{{ $source->statusLabel() }}</span></div>
    <div><strong>Prioridade:</strong> {{ $source->priority }}</div>
    <div><strong>Último teste:</strong> {{ $source->last_tested_at?->format('d/m/Y H:i') ?? 'Nunca testada' }}</div>
    <div><strong>Falhas seguidas:</strong> {{ $source->consecutive_failures }}</div>
  </div>
  @if($source->last_test_error)<p class="text-danger small mb-0 mt-2">Motivo da falha: {{ $source->last_test_error }}</p>@endif
  @if($source->last_test_warning)<p class="text-warning small mb-0 mt-1">Aviso: {{ $source->last_test_warning }}</p>@endif
</div>
<form method="post" action="{{ route('admin.sources.update', $source) }}" class="card p-4">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">URL</label><input class="form-control" name="url" value="{{ old('url', $source->url) }}" required></div>
    <div class="col-md-2"><label class="form-label">Formato</label><select class="form-select" name="format">@foreach(['hls','mp4','webm'] as $f)<option value="{{ $f }}" @selected(old('format', $source->format) === $f)>{{ strtoupper($f) }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Prioridade</label><input class="form-control" type="number" name="priority" min="0" max="1000" value="{{ old('priority', $source->priority) }}"></div>
    <div class="col-md-2"><label class="form-label d-block">Ativa</label><input type="checkbox" name="active" value="1" @checked(old('active', $source->active))></div>
    <div class="col-md-4"><label class="form-label">Tipo de licença</label><select class="form-select" name="license_type" required>@foreach(\App\Http\Controllers\Admin\MediaSourceController::LICENSE_TYPES as $value => $label)<option value="{{ $value }}" @selected(old('license_type', $source->license_type) === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label">Licença registrada (resumo)</label><input class="form-control" name="license" value="{{ old('license', $source->license) }}" required></div>
    <div class="col-md-4"><label class="form-label">Detentor dos direitos</label><input class="form-control" name="rights_holder" value="{{ old('rights_holder', $source->rights_holder) }}" required></div>
    <div class="col-md-5"><label class="form-label">Prova da licença (URL)</label><input class="form-control" type="url" name="rights_url" value="{{ old('rights_url', $source->rights_url) }}" required></div>
    <div class="col-md-4"><label class="form-label">Territórios permitidos</label><input class="form-control" name="territories" value="{{ old('territories', $source->territories) }}" required></div>
    <div class="col-md-3"><label class="form-label">Validade (opcional)</label><input class="form-control" type="date" name="valid_until" value="{{ old('valid_until', $source->valid_until?->format('Y-m-d')) }}"></div>
    <div class="col-12"><label class="form-label">Legendas (JSON ou linhas lang|Rótulo|URL)</label><textarea class="form-control" name="subtitles" rows="3">{{ old('subtitles', $source->subtitles ? json_encode($source->subtitles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') }}</textarea></div>
  </div>
  <div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Salvar</button><a class="btn btn-outline-light" href="{{ route('admin.sources.index') }}">Voltar</a></div>
</form>
@endsection
