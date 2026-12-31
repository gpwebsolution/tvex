<!doctype html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'TVEX') | Movies, Series & Live TV</title>
<link rel="icon" type="image/png" href="{{ asset('images/tvex-logo.png') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="{{ asset('css/tvex.css') }}" rel="stylesheet">
@stack('head')
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top tv-nav">
  <div class="container-fluid px-3 px-lg-4">
    <a class="navbar-brand tv-logo" href="{{ route('home') }}"><img src="{{ asset('images/tvex-logo.png') }}" alt="TVEX — Movies, Series & Live TV" class="tv-logo-img"></a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        @foreach (['home'=>'Início','movies.index'=>'Filmes','series.index'=>'Séries','cartoons.index'=>'Desenhos','documentaries.index'=>'Documentários','channels.index'=>'TV ao vivo','sports.index'=>'Esportes'] as $route => $label)
          @if (Route::has($route))<li class="nav-item"><a class="nav-link @if(request()->routeIs($route)) active @endif" href="{{ route($route) }}">{{ $label }}</a></li>@endif
        @endforeach
      </ul>
      <form class="d-flex me-lg-3 my-2 my-lg-0" role="search" action="{{ route('search') }}" method="get">
        <input class="form-control form-control-sm" type="search" name="q" value="{{ request('q') }}" placeholder="Pesquisar..." aria-label="Pesquisar">
      </form>
      @auth
        <a class="nav-link d-inline-block me-2 @if(request()->routeIs('continue.index')) active @endif" href="{{ route('continue.index') }}">Continuar</a>
        <a class="nav-link d-inline-block me-2" href="{{ route('favorites.index') }}">Minha lista</a>
        <a class="nav-link d-inline-block me-2" href="{{ route('history.index') }}">Histórico</a>
        @if(auth()->user()->isAdmin())<a class="nav-link d-inline-block me-2" href="{{ route('admin.dashboard') }}">Admin</a>@endif
        <a class="nav-link d-inline-block me-2" href="{{ route('profiles.index') }}">{{ $activeProfile?->name ?? auth()->user()->name }}</a>
        <a class="nav-link d-inline-block me-2" href="{{ route('profile.edit') }}">Conta</a>
        <form method="post" action="{{ route('logout') }}" class="d-inline">@csrf<button class="btn btn-outline-light btn-sm">Sair</button></form>
      @else
        <a class="btn btn-link text-white" href="{{ route('login') }}">Entrar</a>
        <a class="btn btn-primary" href="{{ route('register') }}">Criar conta</a>
      @endauth
    </div>
  </div>
</nav>
<main>
  @if (! empty($siteNotice))<div class="alert alert-info alert-dismissible fade show m-3" role="status">{{ $siteNotice }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div>@endif
  @if (session('status'))<div class="alert alert-success alert-dismissible fade show m-3" role="status">{{ session('status') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div>@endif
  @if ($errors->any())<div class="alert alert-danger alert-dismissible fade show m-3" role="alert">{{ $errors->first() }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div>@endif
  @yield('content')
</main>
<footer class="tv-footer">
  TVEX · Conteúdo gratuito, de domínio público, licenciado ou disponibilizado oficialmente.
  <div class="mt-2"><a href="{{ route('legal.privacy') }}">Privacidade</a> · <a href="{{ route('legal.terms') }}">Termos de uso</a></div>
  <div class="mt-1">This product uses the TMDB API but is not endorsed or certified by TMDB.</div>
</footer>
<div class="modal fade" id="tvConfirmModal" tabindex="-1" aria-labelledby="tvConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title h5" id="tvConfirmTitle">Confirmar ação</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
      <div class="modal-body" id="tvConfirmMessage">Tem certeza?</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-danger" id="tvConfirmOk">Confirmar</button></div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script src="{{ asset('js/tvex.js') }}"></script>
@stack('scripts')
</body>
</html>
