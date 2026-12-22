@if ($page->hasPages())
    @php
        $current = $page->currentPage();
        $last = $page->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp
    <nav class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 pt-3 mt-2 border-top" aria-label="Phân trang">
        <span class="text-muted small">
            Trang <strong>{{ $current }}</strong> / {{ $last }} ({{ $page->total() }} mục)
        </span>
        <ul class="pagination pagination-sm flex-wrap justify-content-center mb-0">
            @if ($page->onFirstPage())
                <li class="page-item disabled"><span class="page-link" aria-disabled="true">« Trước</span></li>
            @else
                <li class="page-item"><a class="page-link" rel="prev" href="{{ $page->previousPageUrl() }}">« Trước</a></li>
            @endif

            @if ($start > 1)
                <li class="page-item"><a class="page-link" href="{{ $page->url(1) }}">1</a></li>
                @if ($start > 2)
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                @endif
            @endif

            @for ($i = $start; $i <= $end; $i++)
                @if ($i === $current)
                    <li class="page-item active" aria-current="page"><span class="page-link">{{ $i }}</span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $page->url($i) }}">{{ $i }}</a></li>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                @endif
                <li class="page-item"><a class="page-link" href="{{ $page->url($last) }}">{{ $last }}</a></li>
            @endif

            @if ($page->hasMorePages())
                <li class="page-item"><a class="page-link" rel="next" href="{{ $page->nextPageUrl() }}">Sau »</a></li>
            @else
                <li class="page-item disabled"><span class="page-link" aria-disabled="true">Sau »</span></li>
            @endif
        </ul>
    </nav>
@endif
