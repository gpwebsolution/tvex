<section class="tv-section" data-continue-section>
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h2 class="tv-section-title">Continue assistindo</h2>
    <a href="{{ route('continue.index') }}">Ver tudo</a>
  </div>
  <div class="tv-carousel" data-carousel>
    <button type="button" class="tv-arrow prev" aria-label="Anterior"><i data-lucide="chevron-left"></i></button>
    <div class="tv-track">
      @foreach($items as $item)
        <article class="tv-card tv-continue-card">
          <a href="{{ $item['url'] }}" aria-label="{{ $item['title'] }} — continuar">
            <div class="poster">
              @if($item['poster'])<img src="{{ $item['poster'] }}" alt="{{ $item['title'] }}" loading="lazy">@else<span class="tv-placeholder">{{ mb_strtoupper(mb_substr($item['title'], 0, 2)) }}</span>@endif
              <span class="tv-play"><i data-lucide="play"></i></span>
            </div>
            <h3>{{ $item['title'] }}</h3>
            <div class="tv-meta"><span>{{ $item['subtitle'] }}</span></div>
            <div class="tv-progress" aria-label="{{ $item['percent'] }}% assistido"><span style="width: {{ $item['percent'] }}%"></span></div>
            <div class="tv-meta"><span>{{ $item['remaining_text'] }}</span></div>
          </a>
        </article>
      @endforeach
    </div>
    <button type="button" class="tv-arrow next" aria-label="Próximo"><i data-lucide="chevron-right"></i></button>
  </div>
</section>
