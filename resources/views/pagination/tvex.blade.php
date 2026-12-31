@if ($paginator->hasPages())
  <nav class="tv-pagination" role="navigation" aria-label="Paginação">
    <p class="tv-pagination-info small text-secondary mb-0">
      Exibindo <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong> de <strong>{{ $paginator->total() }}</strong>
    </p>
    <div class="tv-pagination-controls">
      <ul class="pagination tv-pagination-list mb-0">
        <li class="page-item @if($paginator->onFirstPage()) disabled @endif">
          @if ($paginator->onFirstPage())
            <span class="page-link" aria-disabled="true" aria-label="Página anterior">‹ <span class="d-none d-sm-inline">Anterior</span></span>
          @else
            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">‹ <span class="d-none d-sm-inline">Anterior</span></a>
          @endif
        </li>
        @foreach ($elements as $element)
          @if (is_string($element))
            <li class="page-item disabled tv-page-number" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
          @endif
          @if (is_array($element))
            @foreach ($element as $page => $url)
              <li class="page-item tv-page-number @if ($page == $paginator->currentPage()) active @endif" @if ($page == $paginator->currentPage()) aria-current="page" @endif>
                @if ($page == $paginator->currentPage())
                  <span class="page-link">{{ $page }}</span>
                @else
                  <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                @endif
              </li>
            @endforeach
          @endif
        @endforeach
        <li class="page-item @if(! $paginator->hasMorePages()) disabled @endif">
          @if ($paginator->hasMorePages())
            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Próxima página"><span class="d-none d-sm-inline">Próxima</span> ›</a>
          @else
            <span class="page-link" aria-disabled="true" aria-label="Próxima página"><span class="d-none d-sm-inline">Próxima</span> ›</span>
          @endif
        </li>
      </ul>
      <span class="tv-pagination-compact small text-secondary">Página <strong>{{ $paginator->currentPage() }}</strong> de <strong>{{ $paginator->lastPage() }}</strong></span>
    </div>
  </nav>
@endif
