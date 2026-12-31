@extends('layouts.admin')
@section('title', 'Configurações')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">Configurações</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="card p-4 mb-4">
  @csrf @method('PUT')
  @forelse($settings as $setting)
    <div class="mb-3">
      <label class="form-label">{{ $setting->key }}</label>
      <input class="form-control" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}">
    </div>
  @empty
    <p class="text-secondary">Nenhuma configuração cadastrada ainda.</p>
  @endforelse
  <div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Nova chave</label><input class="form-control" name="new_key" placeholder="ex.: site_aviso"></div>
    <div class="col-md-6"><label class="form-label">Valor</label><input class="form-control" name="new_value"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Salvar</button></div>
  </div>
</form>
@endsection
