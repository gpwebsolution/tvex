@extends('layouts.app')
@section('title', 'Entrar na TV')
@section('content')
<div class="container py-5" style="max-width: 560px">
  <div class="card p-4">
    <h1 class="h3 mb-2">Entrar na TV</h1>
    @if (session('status'))
      <div class="alert alert-success">{{ session('status') }}</div>
    @elseif ($pendingDevice)
      <p class="text-secondary">Confira o aparelho que está pedindo acesso à sua conta.</p>
      <div class="border rounded p-3 mb-3">
        <div class="tv-meta">Aparelho</div>
        <div class="fw-semibold fs-5">{{ $pendingDevice->device_name ?: 'Aparelho sem nome' }}</div>
        <div class="tv-meta mt-2">Código</div>
        <div class="fw-semibold" style="letter-spacing: .15em">{{ $pendingDevice->formattedUserCode() }}</div>
        <div class="tv-meta mt-2">Expira em {{ $pendingDevice->expires_at->format('H:i') }}</div>
      </div>
      <p class="text-secondary small">Se você não reconhece este aparelho, cancele e use outro código.</p>
      <form method="POST" action="{{ route('tv.confirm.authorize') }}" class="d-flex gap-2 flex-wrap">
        @csrf
        <input type="hidden" name="code" value="{{ $pendingDevice->formattedUserCode() }}">
        <button class="btn btn-primary" type="submit">Autorizar acesso</button>
        <a class="btn btn-outline-light" href="{{ route('tv.confirm') }}">Cancelar</a>
      </form>
    @else
      <p class="text-secondary">Digite o código exibido na TV para autorizar o acesso deste aparelho à sua conta.</p>
      @if ($invalidCode)
        <div class="alert alert-danger">Código inválido ou expirado.</div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
      @endif
      <form method="POST" action="{{ route('tv.confirm.submit') }}" class="d-flex gap-2 flex-wrap">
        @csrf
        <input class="form-control text-uppercase" style="max-width: 260px; letter-spacing: .15em" name="code" value="{{ $code }}" maxlength="16" required placeholder="CÓDIGO DA TV" autocomplete="off">
        <button class="btn btn-primary" type="submit">Continuar</button>
      </form>
    @endif
  </div>
</div>
@endsection
