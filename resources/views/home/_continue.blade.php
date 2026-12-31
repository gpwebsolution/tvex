<section class="tv-section">
  <h2 class="tv-section-title mb-2">Continue assistindo</h2>
  <div class="tv-track">
    @foreach($items as $item)
      <a class="tv-card" href="{{ $item['url'] }}">
        <div class="poster">
          @if($item['poster'])<img src="{{ $item['poster'] }}" alt="{{ $item['title'] }}" loading="lazy">@else<span class="tv-placeholder">{{ mb_strtoupper(mb_substr($item['title'], 0, 2)) }}</span>@endif
          <span class="tv-play"><i data-lucide="play"></i></span>
        </div>
        <h3>{{ $item['title'] }}</h3>
        <div class="tv-progress"><span style="width: {{ $item['percent'] }}%"></span></div>
      </a>
    @endforeach
  </div>
</section>
