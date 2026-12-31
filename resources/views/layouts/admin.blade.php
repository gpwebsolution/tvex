@extends('layouts.app')
@section('content')
<div class="container-fluid px-3 px-lg-4 py-3">
  <nav class="tv-admin-nav" aria-label="Administração">
    <a class="@if(request()->routeIs('admin.dashboard')) active @endif" href="{{ route('admin.dashboard') }}">Dashboard</a>
    <a class="@if(request()->routeIs('admin.users.*')) active @endif" href="{{ route('admin.users.index') }}">Usuários</a>
    <a class="@if(request()->routeIs('admin.movies.*')) active @endif" href="{{ route('admin.movies.index') }}">Filmes</a>
    <a class="@if(request()->routeIs('admin.series.*')) active @endif" href="{{ route('admin.series.index') }}">Séries</a>
    <a class="@if(request()->routeIs('admin.channels.*')) active @endif" href="{{ route('admin.channels.index') }}">Canais</a>
    <a class="@if(request()->routeIs('admin.taxonomies.*')) active @endif" href="{{ route('admin.taxonomies.index', 'categories') }}">Categorias</a>
    <a href="{{ route('admin.taxonomies.index', 'genres') }}">Gêneros</a>
    <a href="{{ route('admin.taxonomies.index', 'channel_categories') }}">Cat. canais</a>
    <a class="@if(request()->routeIs('admin.banners.*')) active @endif" href="{{ route('admin.banners.index') }}">Banners</a>
    <a class="@if(request()->routeIs('admin.sources.*')) active @endif" href="{{ route('admin.sources.index') }}">Fontes</a>
    <a class="@if(request()->routeIs('admin.settings.*')) active @endif" href="{{ route('admin.settings.index') }}">Configurações</a>
  </nav>
  @yield('admin-content')
</div>
@endsection
