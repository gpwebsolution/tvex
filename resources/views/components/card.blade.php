<article class="tv-card">
  <a href="{{ $url }}" aria-label="{{ $title }}">
    <div class="poster">
      @if($poster)
        <img src="{{ $poster }}" alt="{{ $title }}" loading="lazy">
      @else
        <span class="tv-placeholder">{{ mb_strtoupper(mb_substr($title, 0, 2)) }}</span>
      @endif
      @if($badge)<span class="tv-badge">{{ $badge }}</span>@endif
      @if($ratingText)<span class="tv-badge rate">{{ $ratingText }}</span>@endif
      @if($canPlay && $playUrl)<span class="tv-play" aria-label="Assistir"><i data-lucide="play"></i></span>@endif
    </div>
    <h3>{{ $title }}</h3>
    <div class="tv-meta">
      @if($isMovie || $isSeries)
        @if($year)<span>{{ $year }}</span>@endif
        @if($genreName)<span>{{ $genreName }}</span>@endif
      @else
        <span>{{ $channelMeta }}</span>
      @endif
    </div>
  </a>
  @auth
    <form method="post" action="{{ route('favorites.store') }}" class="mt-1">
      @csrf
      <input type="hidden" name="type" value="{{ $favoriteType }}">
      <input type="hidden" name="id" value="{{ $item->id }}">
      <button class="btn btn-sm btn-link p-0 text-secondary" aria-label="{{ $favorited ? 'Remover da minha lista' : 'Adicionar à minha lista' }}">
        <i data-lucide="{{ $favorited ? 'bookmark-check' : 'bookmark' }}"></i> {{ $favorited ? 'Na lista' : 'Minha lista' }}
      </button>
    </form>
  @endauth
</article>
