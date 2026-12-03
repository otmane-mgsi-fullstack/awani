@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp
    <div class="pg-bar">
        <small class="text-secondary">
            Affichage de {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }}
            sur {{ $paginator->total() }} résultat{{ $paginator->total() > 1 ? 's' : '' }}
        </small>
        <div class="pg">
            @if ($paginator->onFirstPage())
                <button disabled aria-label="Page précédente"><i data-lucide="chevron-left"></i></button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" aria-label="Page précédente"><i data-lucide="chevron-left"></i></a>
            @endif

            @if ($current > 3)
                <a href="{{ $paginator->url(1) }}">1</a>
                @if ($current > 4)
                    <button disabled>…</button>
                @endif
            @endif

            @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                @if ($page == $current)
                    <button class="on" aria-current="page">{{ $page }}</button>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($current < $last - 2)
                @if ($current < $last - 3)
                    <button disabled>…</button>
                @endif
                <a href="{{ $paginator->url($last) }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" aria-label="Page suivante"><i data-lucide="chevron-right"></i></a>
            @else
                <button disabled aria-label="Page suivante"><i data-lucide="chevron-right"></i></button>
            @endif
        </div>
    </div>
@endif
