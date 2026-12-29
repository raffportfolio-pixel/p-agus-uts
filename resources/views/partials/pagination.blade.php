@if ($paginator->hasPages())
    <nav class="pagination-wrap" aria-label="Navigasi Halaman">
        <div>
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>-<strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
        </div>
        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-btn disabled" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="page-btn" rel="prev">Sebelumnya</a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="page-btn active" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="page-btn" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="page-btn" rel="next">Berikutnya</a>
            @else
                <span class="page-btn disabled" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
