@if ($page->hasPages())
    @php
        $current = $page->currentPage();
        $last = $page->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp
    <nav class="pagination" aria-label="Phân trang">
        <span class="muted small">
            Trang <strong>{{ $current }}</strong> / {{ $last }} ({{ $page->total() }} mục)
        </span>
        <ul class="bs-pagination">
            @if ($page->onFirstPage())
                <li class="page-item is-disabled"><span class="page-link" aria-disabled="true">« Trước</span></li>
            @else
                <li class="page-item"><a class="page-link" rel="prev" href="{{ $page->previousPageUrl() }}">« Trước</a></li>
            @endif

            @if ($start > 1)
                <li class="page-item"><a class="page-link" href="{{ $page->url(1) }}">1</a></li>
                @if ($start > 2)
                    <li class="page-item is-disabled"><span class="page-link">…</span></li>
                @endif
            @endif

            @for ($i = $start; $i <= $end; $i++)
                @if ($i === $current)
                    <li class="page-item is-active" aria-current="page"><span class="page-link">{{ $i }}</span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $page->url($i) }}">{{ $i }}</a></li>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <li class="page-item is-disabled"><span class="page-link">…</span></li>
                @endif
                <li class="page-item"><a class="page-link" href="{{ $page->url($last) }}">{{ $last }}</a></li>
            @endif

            @if ($page->hasMorePages())
                <li class="page-item"><a class="page-link" rel="next" href="{{ $page->nextPageUrl() }}">Sau »</a></li>
            @else
                <li class="page-item is-disabled"><span class="page-link" aria-disabled="true">Sau »</span></li>
            @endif
        </ul>
    </nav>
@endif
