@extends('layouts.app')
@section('title', 'Entrar na TV')
@section('content')
<div class="container py-5" style="max-width: 560px">
  <div class="card p-4">
    <h1 class="h3 mb-2">Entrar na TV</h1>
    <p class="text-secondary">Digite o código exibido na TV para autorizar o acesso deste aparelho à sua conta.</p>
    @if (session('status'))
      <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('tv.confirm.submit') }}" class="d-flex gap-2 flex-wrap">
      @csrf
      <input class="form-control text-uppercase" style="max-width: 260px; letter-spacing: .15em" name="code" value="{{ $code }}" maxlength="16" required placeholder="CÓDIGO DA TV" autocomplete="off">
      <button class="btn btn-primary" type="submit">Autorizar acesso</button>
    </form>
  </div>
</div>
@endsection
