@if($paginator->hasPages())
    <nav class="dataset-pagination" aria-label="Dataset pages">
        <p class="dataset-pagination__summary">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </p>
        <div class="dataset-pagination__links">
            @if($paginator->onFirstPage())
                <span class="dataset-page is-disabled" aria-disabled="true">Previous</span>
            @else
                <a class="dataset-page" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if($page === $paginator->currentPage())
                    <span class="dataset-page is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="dataset-page" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a class="dataset-page" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="dataset-page is-disabled" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
