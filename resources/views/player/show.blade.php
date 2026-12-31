@extends('layouts.app')
@section('title', $title)
@push('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
<link href="https://vjs.zencdn.net/8.16.1/video-js.css" rel="stylesheet">
@endpush
@section('content')
<div class="container-fluid px-3 px-lg-4 py-4">
  <a href="{{ $backUrl }}" class="d-inline-flex align-items-center gap-1 mb-3"><i data-lucide="arrow-left"></i> Voltar</a>
  <h1 class="h3 fw-bold mb-1">{{ $title }}</h1>
  @if($subtitle)<p class="text-secondary">{{ $subtitle }}</p>@endif
  <div class="tv-player-wrap mb-3">
    <video
      id="tvex-player"
      class="video-js vjs-default-skin vjs-big-play-centered"
      controls
      preload="metadata"
      playsinline
      data-resume="{{ $isLive ? 0 : (int) $resumePosition }}"
      data-is-live="{{ $isLive ? '1' : '0' }}"
      data-duration="{{ $source->format === 'hls' ? 0 : 0 }}"
      data-watchable-type="{{ $watchableType }}"
      data-watchable-id="{{ $playable->id }}"
      data-save-url="{{ auth()->check() && ! $isLive ? route('history.update') : '' }}"
      data-source-url="{{ $source->url }}"
      data-source-type="{{ $source->format === 'hls' ? 'application/x-mpegURL' : ($source->format === 'webm' ? 'video/webm' : 'video/mp4') }}"
      data-sources="{{ json_encode($playerSources, JSON_UNESCAPED_SLASHES) }}"
    >
      @foreach((array) ($source->subtitles ?? []) as $track)
        @if(!empty($track['url']))
          <track kind="subtitles" label="{{ $track['label'] ?? ($track['lang'] ?? 'Legenda') }}" srclang="{{ $track['lang'] ?? 'pt' }}" src="{{ $track['url'] }}" @if(($track['lang'] ?? 'pt') === 'pt') default @endif>
        @endif
      @endforeach
    </video>
  </div>
  <div id="tvex-player-error" class="alert alert-danger d-none" role="alert"></div>
  <div class="d-flex gap-2 mb-3">
    <select id="tvex-quality" class="form-select form-select-sm w-auto d-none" aria-label="Qualidade"></select>
    <select id="tvex-audio" class="form-select form-select-sm w-auto d-none" aria-label="Áudio"></select>
  </div>
  <div class="d-flex flex-wrap gap-2">
    @if($previousUrl)<a class="btn btn-outline-light" href="{{ $previousUrl }}">Episódio anterior</a>@endif
    @if($nextUrl)<a class="btn btn-primary" href="{{ $nextUrl }}">Próximo episódio</a>@endif
  </div>
  <p class="small text-secondary mt-3 mb-0">Fonte: {{ $source->license }} · Formato: {{ strtoupper($source->format) }} · Verificada em {{ $source->verified_at?->format('d/m/Y H:i') }}.</p>
</div>
@endsection
@push('scripts')
<script src="https://vjs.zencdn.net/8.16.1/video.min.js"></script>
<script src="{{ asset('js/player.js') }}"></script>
@endpush
