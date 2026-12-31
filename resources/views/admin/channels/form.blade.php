@extends('layouts.admin')
@section('title', $channel->exists ? 'Editar canal' : 'Novo canal')
@section('admin-content')
<h1 class="h3 fw-bold mb-3">{{ $channel->exists ? 'Editar canal' : 'Novo canal' }}</h1>
<form method="post" action="{{ $channel->exists ? route('admin.channels.update', $channel) : route('admin.channels.store') }}" class="card p-4">
@csrf @if($channel->exists) @method('PUT') @endif
<div class="row g-3">
  <div class="col-md-8"><label class="form-label">Nome</label><input class="form-control" name="name" value="{{ old('name', $channel->name) }}" required></div>
  <div class="col-md-4"><label class="form-label">Slug (opcional)</label><input class="form-control" name="slug" value="{{ old('slug', $channel->slug) }}"></div>
  <div class="col-md-6"><label class="form-label">Categoria</label><select class="form-select" name="channel_category_id" required><option value="">Selecione</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('channel_category_id', $channel->channel_category_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label">Logo (URL)</label><input class="form-control" name="logo_url" value="{{ old('logo_url', $channel->logo_url) }}"></div>
  <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="description" rows="2">{{ old('description', $channel->description) }}</textarea></div>
  <div class="col-md-2"><label class="form-label">País</label><input class="form-control" name="country" maxlength="2" value="{{ old('country', $channel->country ?? 'BR') }}" required></div>
  <div class="col-md-3"><label class="form-label">Idioma</label><input class="form-control" name="language" value="{{ old('language', $channel->language ?? 'pt-BR') }}" required></div>
  <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status">@foreach(['unknown'=>'Não verificado','online'=>'Online','offline'=>'Offline'] as $v=>$l)<option value="{{ $v }}" @selected(old('status', $channel->status ?? 'unknown')===$v)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label d-block">Ativo</label><input type="checkbox" name="active" value="1" @checked(old('active', $channel->exists ? $channel->active : true))></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Salvar</button><a class="btn btn-outline-light" href="{{ route('admin.channels.index') }}">Voltar</a></div>
</form>
@endsection
