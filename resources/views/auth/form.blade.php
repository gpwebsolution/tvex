@extends('layouts.app')
@section('title', $heading)
@section('content')
<form method="post" action="{{ $action }}" class="tv-panel">
  @csrf
  <h1 class="h3 mb-4">{{ $heading }}</h1>
  @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
  @if ($mode === 'register')
    <label class="form-label" for="name">Nome</label>
    <input class="form-control mb-3" id="name" name="name" value="{{ old('name') }}" required>
  @endif
  <label class="form-label" for="email">E-mail</label>
  <input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email', request('email')) }}" required>
  @if ($mode !== 'forgot')
    <label class="form-label" for="password">Senha</label>
    <input class="form-control mb-3" id="password" type="password" name="password" required>
  @endif
  @if (in_array($mode, ['register', 'reset']))
    <label class="form-label" for="password_confirmation">Confirme a senha</label>
    <input class="form-control mb-3" id="password_confirmation" type="password" name="password_confirmation" required>
  @endif
  @if ($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
  @if ($mode === 'login')
    <label class="d-block mb-3"><input type="checkbox" name="remember"> Manter conectado</label>
  @endif
  <button class="btn btn-primary w-100">{{ $button }}</button>
  @if ($mode === 'login')
    <a class="d-block mt-3" href="{{ route('password.request') }}">Esqueci minha senha</a>
    <a class="d-block mt-1" href="{{ route('register') }}">Criar conta</a>
  @endif
  @if (in_array($mode, ['register', 'forgot']))
    <a class="d-block mt-3" href="{{ route('login') }}">Já tenho conta</a>
  @endif
</form>
@endsection
