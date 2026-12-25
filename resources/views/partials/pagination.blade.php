<nav class="pagination" aria-label="{{ $paginationLabel ?? 'Catalogue pagination' }}">
    @if (!$paginator->onFirstPage())
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
    @elseif ($numbered ?? false)
        <span aria-disabled="true">Previous</span>
    @endif
    @if ($numbered ?? false)
        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
    @else
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @endif
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @elseif ($numbered ?? false)
        <span aria-disabled="true">Next</span>
    @endif
</nav>
