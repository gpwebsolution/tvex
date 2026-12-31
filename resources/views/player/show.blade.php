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
  <div class="tvex-player-shell @if($isLive) is-live @endif" id="tvex-player-shell" data-title="{{ $title }}" data-back-url="{{ $backUrl }}">
    <video
      id="tvex-player"
      class="video-js vjs-default-skin tvex-video"
      preload="metadata"
      playsinline
      webkit-playsinline
      x-webkit-airplay="allow"
      data-resume="{{ $isLive ? 0 : (int) $resumePosition }}"
      data-is-live="{{ $isLive ? '1' : '0' }}"
      data-duration="0"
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

    <div class="tvex-player-ui" id="tvex-player-ui">
      <div class="tvex-player-top">
        <a class="tvex-icon-btn tvex-player-back" href="{{ $backUrl }}" aria-label="Voltar"><i data-lucide="arrow-left"></i></a>
        <div class="tvex-player-heading">
          <strong>{{ $title }}</strong>
          @if($subtitle)<span>{{ $subtitle }}</span>@endif
        </div>
        <button type="button" class="tvex-icon-btn tvex-cast-btn" data-cast-trigger aria-label="Transmitir para TV" title="Transmitir para TV">
          <i data-lucide="cast"></i><span class="tvex-cast-label">Transmitir</span>
        </button>
      </div>

      <div class="tvex-player-center">
        @unless($isLive)
          <button type="button" class="tvex-skip-btn" id="tvex-back-10" aria-label="Voltar 10 segundos">
            <i data-lucide="rotate-ccw"></i><span>10</span>
          </button>
        @endunless
        <button type="button" class="tvex-center-play" id="tvex-play-center" aria-label="Reproduzir">
          <span class="tvex-icon-play"><i data-lucide="play"></i></span>
          <span class="tvex-icon-pause d-none"><i data-lucide="pause"></i></span>
        </button>
        @unless($isLive)
          <button type="button" class="tvex-skip-btn" id="tvex-forward-10" aria-label="Avançar 10 segundos">
            <i data-lucide="rotate-cw"></i><span>10</span>
          </button>
        @endunless
      </div>

      <div class="tvex-player-bottom">
        @unless($isLive)
          <div class="tvex-progress-wrap">
            <input id="tvex-seek" class="tvex-seek" type="range" min="0" max="100" step="0.1" value="0" aria-label="Progresso do vídeo">
          </div>
        @endunless
        <div class="tvex-player-controls">
          <div class="tvex-controls-left">
            <button type="button" class="tvex-icon-btn" id="tvex-play-bottom" aria-label="Reproduzir">
              <span class="tvex-icon-play"><i data-lucide="play"></i></span>
              <span class="tvex-icon-pause d-none"><i data-lucide="pause"></i></span>
            </button>
            @unless($isLive)
              <button type="button" class="tvex-icon-btn tvex-hide-sm" id="tvex-back-10-bottom" aria-label="Voltar 10 segundos"><i data-lucide="rotate-ccw"></i></button>
              <button type="button" class="tvex-icon-btn tvex-hide-sm" id="tvex-forward-10-bottom" aria-label="Avançar 10 segundos"><i data-lucide="rotate-cw"></i></button>
            @endunless
            <div class="tvex-volume">
              <button type="button" class="tvex-icon-btn" id="tvex-mute" aria-label="Silenciar">
                <span class="tvex-icon-volume"><i data-lucide="volume-2"></i></span>
                <span class="tvex-icon-muted d-none"><i data-lucide="volume-x"></i></span>
              </button>
              <input id="tvex-volume" class="tvex-volume-range" type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
            </div>
            @unless($isLive)
              <span class="tvex-time"><span id="tvex-current">0:00</span> / <span id="tvex-duration">0:00</span></span>
            @else
              <span class="tvex-live"><span class="tvex-live-dot"></span> AO VIVO</span>
            @endunless
          </div>
          <div class="tvex-controls-right">
            <button type="button" class="tvex-icon-btn tvex-cast-btn" data-cast-trigger aria-label="Transmitir para TV" title="Transmitir para TV">
              <i data-lucide="cast"></i><span class="tvex-cast-label">Transmitir</span>
            </button>
            <button type="button" class="tvex-icon-btn" id="tvex-pip" aria-label="Picture-in-picture" title="Picture-in-picture"><i data-lucide="picture-in-picture-2"></i></button>
            <button type="button" class="tvex-icon-btn" id="tvex-settings-toggle" aria-label="Configurações do player" aria-controls="tvex-settings-panel" aria-expanded="false" title="Configurações"><i data-lucide="settings"></i></button>
            <button type="button" class="tvex-icon-btn" id="tvex-fullscreen" aria-label="Tela cheia" title="Tela cheia">
              <span class="tvex-icon-expand"><i data-lucide="maximize"></i></span>
              <span class="tvex-icon-compress d-none"><i data-lucide="minimize"></i></span>
            </button>
          </div>
        </div>
      </div>

      <div class="tvex-settings-panel d-none" id="tvex-settings-panel" role="dialog" aria-label="Configurações do player">
        <div class="tvex-settings-head">
          <strong>Configurações</strong>
          <button type="button" class="tvex-icon-btn" id="tvex-settings-close" aria-label="Fechar configurações"><i data-lucide="x"></i></button>
        </div>
        <div class="tvex-settings-group">
          <label for="tvex-speed">Velocidade</label>
          <select id="tvex-speed" class="form-select form-select-sm">
            <option value="0.5">0,5x</option>
            <option value="0.75">0,75x</option>
            <option value="1" selected>Normal (1x)</option>
            <option value="1.25">1,25x</option>
            <option value="1.5">1,5x</option>
            <option value="2">2x</option>
          </select>
        </div>
        <div class="tvex-settings-group" id="tvex-quality-group">
          <label for="tvex-quality">Qualidade</label>
          <select id="tvex-quality" class="form-select form-select-sm" aria-label="Qualidade"></select>
        </div>
        <div class="tvex-settings-group" id="tvex-audio-group">
          <label for="tvex-audio">Áudio</label>
          <select id="tvex-audio" class="form-select form-select-sm" aria-label="Áudio"></select>
        </div>
        <div class="tvex-settings-group" id="tvex-subtitles-group">
          <label for="tvex-subtitles">Legendas</label>
          <select id="tvex-subtitles" class="form-select form-select-sm"></select>
        </div>
        <div class="tvex-settings-actions">
          <button type="button" class="tvex-settings-action" data-cast-trigger><i data-lucide="cast"></i> Transmitir para TV</button>
          <button type="button" class="tvex-settings-action" id="tvex-pip-settings"><i data-lucide="picture-in-picture-2"></i> Picture-in-picture</button>
        </div>
      </div>

      <div class="tvex-player-loading d-none" id="tvex-loading" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> <span>Carregando...</span></div>
      <div class="tvex-cast-badge d-none" id="tvex-cast-badge" role="status"><i data-lucide="cast"></i> <span id="tvex-cast-status">Transmitindo para TV</span></div>
    </div>
  </div>
  <div id="tvex-player-error" class="alert alert-danger d-none mt-3" role="alert"></div>
  <div class="d-flex flex-wrap gap-2 mt-3">
    @if($previousUrl)<a class="btn btn-outline-light" href="{{ $previousUrl }}">Episódio anterior</a>@endif
    @if($nextUrl)<a class="btn btn-primary" href="{{ $nextUrl }}">Próximo episódio</a>@endif
  </div>
  <p class="small text-secondary mt-3 mb-0">Fonte: {{ $source->license }} · Formato: {{ strtoupper($source->format) }} · Verificada em {{ $source->verified_at?->format('d/m/Y H:i') }}.</p>
</div>

<div class="modal fade" id="tvexCastHelp" tabindex="-1" aria-labelledby="tvexCastHelpTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="tvexCastHelpTitle">Transmitir para a TV</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p>O TVEX pode enviar o vídeo para uma TV compatível com Chromecast, Google Cast ou AirPlay quando o navegador oferece suporte e a página está em HTTPS ou em localhost.</p>
        <ol class="mb-3">
          <li>Conecte o celular/computador e a TV na <strong>mesma rede Wi-Fi</strong>.</li>
          <li>Toque em <strong>Transmitir</strong> e escolha a TV na lista de dispositivos.</li>
          <li>Se a TV não aparecer, use o espelhamento de tela: <strong>Android</strong> → Smart View/Transmitir; <strong>iPhone</strong> → Espelhar Tela/AirPlay; <strong>Windows</strong> → Projetar.</li>
          <li>Em Smart TVs, você também pode abrir o navegador da TV e acessar o endereço do TVEX.</li>
        </ol>
        <p class="small text-secondary mb-0">A disponibilidade depende do navegador, do sistema e dos formatos aceitos pela TV. Alguns canais ao vivo e formatos HLS podem não ser compatíveis com o receptor padrão.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendi</button>
      </div>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script src="https://vjs.zencdn.net/8.16.1/video.min.js"></script>
<script src="{{ asset('js/player.js') }}"></script>
@endpush
