@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="disabled">&laquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo;</a>
        @endif

        @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
            @if ($link['active'])
                <span class="active">{{ $link['label'] }}</span>
            @elseif ($link['url'])
                <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @else
                <span class="disabled">{{ $link['label'] }}</span>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">&raquo;</a>
        @else
            <span class="disabled">&raquo;</span>
        @endif
    </nav>
@endif
