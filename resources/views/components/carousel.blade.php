@props(['title', 'items', 'empty' => 'Nada por aqui ainda.'])
<section class="tv-section">
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h2 class="tv-section-title">{{ $title }}</h2>
  </div>
  @if($items->isEmpty())
    <div class="tv-empty py-3">{{ $empty }}</div>
  @else
    <div class="tv-carousel" data-carousel>
      <button type="button" class="tv-arrow prev" aria-label="Anterior"><i data-lucide="chevron-left"></i></button>
      <div class="tv-track">
        @foreach($items as $item)
          <x-card :item="$item" />
        @endforeach
      </div>
      <button type="button" class="tv-arrow next" aria-label="Próximo"><i data-lucide="chevron-right"></i></button>
    </div>
  @endif
</section>
