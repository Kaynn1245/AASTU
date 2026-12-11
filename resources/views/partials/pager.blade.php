@if ($products->hasPages())
    <nav class="pager">
        @if (!$products->onFirstPage())<a href="{{ $products->previousPageUrl() }}">&larr; PREV</a>@endif
        <span>PAGE {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
        @if ($products->hasMorePages())<a href="{{ $products->nextPageUrl() }}">NEXT &rarr;</a>@endif
    </nav>
@endif