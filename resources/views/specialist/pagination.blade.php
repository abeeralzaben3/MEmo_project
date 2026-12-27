@if ($items->hasPages())
    <nav class="sp-actions" aria-label="Pagination">
        @if ($items->previousPageUrl()) <a class="sp-button" href="{{ $items->previousPageUrl() }}">Previous</a> @endif
        <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl()) <a class="sp-button" href="{{ $items->nextPageUrl() }}">Next</a> @endif
    </nav>
@endif
